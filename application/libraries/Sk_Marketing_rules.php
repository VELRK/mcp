<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Pure, deterministic marketing rules. No external AI, I/O, or message dispatch. */
final class Sk_Marketing_rules {
    public const ENGAGED = 1, ENQUIRY = 2, PRICE = 4, BOOKING = 8,
        BUYING = 16, FLOW = 32, REPEAT = 64, OPT_OUT = 128;
    public const CHANNELS = ['website','instagram','facebook','qr','organic','email','referral','other'];
    public const STAGES = ['new','qualified','contacted','converted','lost'];

    public static function flag(string $name): bool {
        $v = function_exists('sk_env') ? sk_env($name, '') : getenv($name);
        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    public static function digits(string $value): ?string {
        $value = preg_replace('/[\s()+-]+/', '', trim($value));
        return preg_match('/^[1-9][0-9]{6,14}$/D', $value) ? $value : null;
    }

    public static function reference(string $text): ?string {
        return preg_match('/\[TAP:([a-f0-9]{24})\]/i', $text, $m) ? strtolower($m[1]) : null;
    }

    /** The caller must only pass authenticated provider metadata, not a query parameter. */
    public static function referral(array $message): ?array {
        $r = $message['referral'] ?? [];
        if (!is_array($r)) return null;
        $id = $r['source_id'] ?? '';
        $type = $r['source_type'] ?? '';
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $id)) return null;
        if (!in_array($type, ['ad','post'], true)) return null;
        return ['key'=>'meta_' . $type . '_' . substr(hash('sha256', $id), 0, 40),
            'channel'=>'meta_'.$type, 'label'=>'Meta '.ucfirst($type).' #'.$id, 'provider_ref'=>$id];
    }

    public static function signals(string $text, bool $flow, bool $order): int {
        $text = substr($text, 0, 3000);
        // Remove attribution tags so tracking metadata cannot influence intent.
        $text = preg_replace('/\[TAP:[a-f0-9]{24}\]/i', '', $text);
        if (preg_match('/^\s*(stop|unsubscribe|opt[ -]?out|remove me|do not (message|contact)|no more messages|நிறுத்து|வேண்டாம்)[\s.!]*$/iu', $text)) {
            return self::OPT_OUT;
        }
        $bits = self::ENGAGED;
        if (preg_match('/\?|\b(enquir(?:y|ies)|interested|details?|available|availability|info|show|venum|iruka|irukka)\b|விவரம்|வேண்டும்/iu', $text)) $bits |= self::ENQUIRY;
        if (preg_match('/\b(price|budget|cost|rate|quote|quotation|evlo|evalo|ethana|vilai)\b|விலை|பட்ஜெட்|₹/iu', $text)) $bits |= self::PRICE;
        if (preg_match('/\b(book(?:ing)?|appointment|demo|site visit|schedule|visit)\b|முன்பதிவு|சந்திப்பு/iu', $text)) $bits |= self::BOOKING;
        if ($order || preg_match('/\b(order|purchase|buy|place order|payment|pay now|confirm order|vang[a-z]*)\b|வாங்க|ஆர்டர்/iu', $text)) $bits |= self::BUYING;
        if ($flow) $bits |= self::FLOW;
        return $bits;
    }

    public static function score(int $mask, bool $optedOut): array {
        if ($optedOut || ($mask & self::OPT_OUT)) return ['score'=>0,'band'=>'suppressed','reasons'=>['Opted out; do not contact']];
        $weights = [self::ENGAGED=>[10,'Inbound engagement'],self::ENQUIRY=>[15,'Product/service enquiry'],
            self::PRICE=>[20,'Pricing or budget signal'],self::BOOKING=>[25,'Booking or demo signal'],
            self::BUYING=>[25,'Purchase signal'],self::FLOW=>[20,'Flow submitted'],self::REPEAT=>[10,'Repeat engagement']];
        $score = 0; $reasons = [];
        foreach ($weights as $bit=>$item) if ($mask & $bit) { $score += $item[0]; $reasons[] = $item[1]; }
        $score = min(100, $score);
        return ['score'=>$score,'band'=>$score>=65?'hot':($score>=35?'warm':'cold'),'reasons'=>$reasons];
    }

    public static function default_graph(): array {
        return ['nodes'=>[
            ['id'=>'start','type'=>'trigger','trigger'=>'new_lead','next'=>'gate','x'=>40,'y'=>40],
            ['id'=>'gate','type'=>'condition','threshold'=>35,'yes'=>'task','no'=>'wait','x'=>300,'y'=>40],
            ['id'=>'wait','type'=>'delay','minutes'=>60,'next'=>'task','x'=>300,'y'=>260],
            ['id'=>'task','type'=>'task','title'=>'Review and qualify the enquiry (check consent before contacting)','next'=>'end','x'=>560,'y'=>150],
            ['id'=>'end','type'=>'end','x'=>820,'y'=>150],
        ]];
    }

    /** Normalize input, reject dangling edges, cycles, disconnected nodes and unsupported actions. */
    public static function validate_graph($raw): array {
        if (!is_array($raw) || !isset($raw['nodes']) || !is_array($raw['nodes']) ||
            count($raw['nodes']) < 2 || count($raw['nodes']) > 25) {
            throw new InvalidArgumentException('Journey must contain 2–25 nodes.');
        }
        $nodes=[]; $start=null; $edges=[];
        foreach ($raw['nodes'] as $n) {
            if (!is_array($n) || !is_string($n['id'] ?? null) ||
                !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D',$n['id']) || isset($nodes[$n['id']])) {
                throw new InvalidArgumentException('Each node needs a unique valid identifier.');
            }
            $id=$n['id']; $type=$n['type']??'';
            if (!in_array($type,['trigger','delay','condition','task','stage','end'],true)) {
                throw new InvalidArgumentException('Unsupported journey action.');
            }
            $node=['id'=>$id,'type'=>$type,
                'x'=>max(0,min(4000,(int)($n['x']??0))), 'y'=>max(0,min(4000,(int)($n['y']??0)))];
            $edges[$id]=[];
            if ($type==='trigger') {
                if ($start!==null || !in_array($n['trigger']??'', ['new_lead','inbound','flow_submitted'],true))
                    throw new InvalidArgumentException('Choose one valid trigger.');
                $start=$id; $node['trigger']=$n['trigger'];
            } elseif ($type==='delay') {
                $v=filter_var($n['minutes']??null,FILTER_VALIDATE_INT);
                if ($v===false || $v<1 || $v>10080) throw new InvalidArgumentException('Delay must be 1–10,080 minutes.');
                $node['minutes']=$v;
            } elseif ($type==='condition') {
                $v=filter_var($n['threshold']??null,FILTER_VALIDATE_INT);
                if ($v===false || $v<0 || $v>100) throw new InvalidArgumentException('Score threshold must be 0–100.');
                $node['threshold']=$v;
            } elseif ($type==='task') {
                $title=is_string($n['title']??null)?trim($n['title']):'';
                if ($title==='' || strlen($title)>160) throw new InvalidArgumentException('Task title is required (max 160 bytes).');
                $node['title']=$title;
            } elseif ($type==='stage') {
                if (!in_array($n['stage']??'', ['new','qualified','contacted'],true)) throw new InvalidArgumentException('Invalid stage change.');
                $node['stage']=$n['stage'];
            }
            foreach ($type==='condition'?['yes','no']:($type==='end'?[]:['next']) as $key) {
                if (!is_string($n[$key]??null) || $n[$key]==='') throw new InvalidArgumentException('Connect every outgoing port.');
                $node[$key]=$n[$key]; $edges[$id][]=$n[$key];
            }
            $nodes[$id]=$node;
        }
        if ($start===null) throw new InvalidArgumentException('A trigger node is required.');
        foreach ($edges as $from=>$targets) foreach ($targets as $target) {
            if (!isset($nodes[$target]) || $target===$start) throw new InvalidArgumentException('Edge target does not exist or points to trigger.');
        }
        $visited=[]; $active=[];
        $visit=function($id) use (&$visit,&$visited,&$active,$edges) {
            if (isset($active[$id])) throw new InvalidArgumentException('Journey cycles are not allowed.');
            if (isset($visited[$id])) return;
            $active[$id]=true;
            foreach($edges[$id] as $next) $visit($next);
            unset($active[$id]); $visited[$id]=true;
        };
        $visit($start);
        if (count($visited)!==count($nodes)) throw new InvalidArgumentException('Every node must be reachable from the trigger.');
        // A finite DAG with every non-end node having successors terminates in an end node.
        return ['start'=>$start,'nodes'=>array_values($nodes)];
    }

    public static function node(array $graph,string $id): array {
        foreach ($graph['nodes'] as $n) if ($n['id']===$id) return $n;
        throw new InvalidArgumentException('Node not found.');
    }

    /** Pure step planning shared by simulation and the transaction-backed worker. */
    public static function plan(array $node,int $score): array {
        switch($node['type']) {
            case 'end': return ['next'=>null,'delay'=>0,'action'=>'end','description'=>'End journey'];
            case 'delay': return ['next'=>$node['next'],'delay'=>$node['minutes'],'action'=>'delay','description'=>'Wait '.$node['minutes'].' minutes'];
            case 'condition':
                $yes=$score >= $node['threshold'];
                return ['next'=>$yes?$node['yes']:$node['no'],'delay'=>0,'action'=>'condition','description'=>'Score >= '.$node['threshold'].': '.($yes?'yes':'no')];
            case 'task': return ['next'=>$node['next'],'delay'=>0,'action'=>'task','description'=>'Create internal task: '.$node['title'],'title'=>$node['title']];
            case 'stage': return ['next'=>$node['next'],'delay'=>0,'action'=>'stage','description'=>'Set stage: '.$node['stage'],'stage'=>$node['stage']];
            case 'trigger': return ['next'=>$node['next'],'delay'=>0,'action'=>'trigger','description'=>'Trigger: '.$node['trigger']];
        }
        throw new InvalidArgumentException('Unsupported action.');
    }

    public static function simulate(array $raw,int $score,bool $suppressed=false): array {
        $graph=self::validate_graph($raw);
        if ($suppressed) return [['node'=>'–','minute'=>0,'description'=>'Stopped: opted out, lost, or converted']];
        $id=$graph['start']; $minute=0; $out=[];
        for($i=0;$i<count($graph['nodes'])&&$id!==null;$i++) {
            $step=self::plan(self::node($graph,$id),max(0,min(100,$score)));
            $out[]=['node'=>$id,'minute'=>$minute,'description'=>$step['description']];
            $minute+=$step['delay']; $id=$step['next'];
        }
        return $out;
    }

    public static function date_value(string $value): ?string {
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('UTC'));
        return $dt && $dt->format('Y-m-d')===$value?$value:null;
    }

    public static function currency(string $value): ?string {
        $value=strtoupper($value);
        return in_array($value,['INR','USD','EUR','GBP','MYR','SGD','AED','AUD','CAD'],true)?$value:null;
    }

    public static function amount(string $value): ?string {
        return preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/D',$value) ? $value:null;
    }

    /** A missing cost is UNKNOWN, not zero; revenue return is not profit margin. */
    public static function roi(float $revenue,?float $cost,int $leads,int $conversions): array {
        return ['return_pct'=>$cost!==null && $cost>0?round(100*($revenue-$cost)/$cost,2):null,
            'cost_per_lead'=>$cost!==null && $leads>0?round($cost/$leads,2):null,
            'cost_per_conversion'=>$cost!==null && $conversions>0?round($cost/$conversions,2):null];
    }
}
