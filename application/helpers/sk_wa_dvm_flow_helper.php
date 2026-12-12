<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dream Villa Makers (Coimbatore) — Location-Based Real Estate WhatsApp Flow & Enquiry Tracking Helper.
 *
 * All locations, project names, descriptions, pricing, approvals, amenities, landmarks,
 * and image URLs below are extracted directly from https://www.dreamvillamakers.com/ .
 */

/**
 * Ensure the Dream Villa Makers property enquiries schema exists.
 */
function sk_wa_dvm_ensure_schema(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $CI =& get_instance();
    if (!$CI) {
        return;
    }
    if (!isset($CI->db)) {
        $CI->load->database();
    }
    $sqlFile = FCPATH . 'database/dvm_property_enquiries.sql';
    if (is_file($sqlFile)) {
        $raw = (string)file_get_contents($sqlFile);
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $raw) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || stripos($stmt, 'CREATE TABLE') === false) {
                continue;
            }
            try {
                $CI->db->query($stmt);
            } catch (Throwable $e) {
                // Table may already exist.
            }
        }
    }
}

/**
 * Official company branding & contact details extracted from https://www.dreamvillamakers.com/ .
 *
 * @return array<string,string>
 */
function sk_wa_dvm_brand_info(): array {
    return [
        'company_name'   => 'Dream Villa Makers',
        'website'        => 'https://www.dreamvillamakers.com/',
        'banner_url'     => 'https://www.dreamvillamakers.com/assets/images/banner/77430883f31b9bbf1eeed7babb5e4800.png',
        'logo_url'       => 'https://www.dreamvillamakers.com/assets/images/logo/logo@2x.webp',
        'headline'       => 'Premium Residential Plots in Coimbatore',
        'tagline'        => 'Building Your Legacy with Trust, Quality, and Excellence',
        'address'        => 'Site No: 268, Royal Castle, Karuvalur Road, Kovilpalayam – 641107, Coimbatore, Tamil Nadu',
        'phone'          => '+91 89889 82030',
        'email'          => 'reachmr.karthick@gmail.com',
        'hours'          => 'Mon - Fri: 08:00 - 20:00 | Sat - Sun: 10:00 - 18:00',
        'template_name'  => 'dream_villa_makers_property_discovery',
        'flow_name'      => 'Dream Villa Makers - Property Discovery and Enquiry',
    ];
}

/**
 * Download & convert the Dream Villa Makers homepage banner image to local JPEG under assets/uploads/whatsapp/.
 * Returns relative upload path + public URL, or empty array on failure.
 *
 * @return array{ok:bool,url?:string,path?:string,error?:string}
 */
function sk_wa_dvm_ensure_local_banner(): array {
    $brand = sk_wa_dvm_brand_info();
    $dir = FCPATH . 'assets/uploads/whatsapp/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $destFile = 'dvm_homepage_banner.jpg';
    $destPath = $dir . $destFile;
    if (is_file($destPath) && filesize($destPath) > 5000) {
        return [
            'ok'   => true,
            'path' => $destPath,
            'url'  => base_url('assets/uploads/whatsapp/' . $destFile),
        ];
    }
    $ch = curl_init($brand['banner_url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_USERAGENT      => 'Mozilla/5.0',
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($raw) || $raw === '' || $code >= 400) {
        return ['ok' => false, 'error' => 'Could not download banner image from dreamvillamakers.com (HTTP ' . $code . ').'];
    }
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $im = @imagecreatefromstring($raw);
        if ($im !== false) {
            $w = imagesx($im);
            $h = imagesy($im);
            $canvas = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopyresampled($canvas, $im, 0, 0, 0, 0, $w, $h, $w, $h);
            $saved = @imagejpeg($canvas, $destPath, 88);
            imagedestroy($canvas);
            imagedestroy($im);
            if ($saved && is_file($destPath)) {
                return [
                    'ok'   => true,
                    'path' => $destPath,
                    'url'  => base_url('assets/uploads/whatsapp/' . $destFile),
                ];
            }
        }
    }
    // Fallback raw write if GD missing
    $pngPath = $dir . 'dvm_homepage_banner.png';
    if (@file_put_contents($pngPath, $raw) !== false) {
        return [
            'ok'   => true,
            'path' => $pngPath,
            'url'  => base_url('assets/uploads/whatsapp/dvm_homepage_banner.png'),
        ];
    }
    return ['ok' => false, 'error' => 'Failed saving banner image locally.'];
}

/**
 * HTTPS endpoint URL for the Dream Villa Makers interactive Flow.
 */
function sk_wa_dvm_flow_endpoint_url(): string {
    $url = function_exists('site_url')
        ? site_url('shopkart-api/whatsapp/flow/dvm')
        : 'https://talkaipilot.com/shopkart-api/whatsapp/flow/dvm';
    if (stripos($url, 'http://') === 0) {
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
            $url = 'https://' . substr($url, strlen('http://'));
        }
    }
    return $url;
}

/**
 * Canonical 11 locations in Coimbatore with exact property counts & metadata.
 *
 * @return array<string,array{id:string,name:string,count:int,label:string,description:string,projects:list<string>}>
 */
function sk_wa_dvm_locations(): array {
    return [
        'kovilpalayam' => [
            'id'          => 'kovilpalayam',
            'name'        => 'Kovilpalayam',
            'count'       => 4,
            'label'       => 'Kovilpalayam – 4 properties',
            'description' => '4 properties • Near Sathy Road & Karuvalur Road',
            'projects'    => [
                'royal-dream-city-kovilpalayam',
                'gem-field-kovilpalayam',
                'vetrivel-avenue-kovilpalayam',
                'royal-castle-kovilpalayam',
            ],
        ],
        'kurumbapalayam' => [
            'id'          => 'kurumbapalayam',
            'name'        => 'Kurumbapalayam',
            'count'       => 2,
            'label'       => 'Kurumbapalayam – 2 properties',
            'description' => '2 properties • Sathy Main Road Corridor',
            'projects'    => [
                'royal-varishtaa-kurumbapalayam',
                'subiksham-grande-kurumbapalayam',
            ],
        ],
        'kariyampalayam' => [
            'id'          => 'kariyampalayam',
            'name'        => 'Kariyampalayam',
            'count'       => 1,
            'label'       => 'Kariyampalayam – 1 property',
            'description' => '1 property • Gated DTCP Villa Plots',
            'projects'    => [
                'royal-gateway-kariyampalayam',
            ],
        ],
        'kunnathur' => [
            'id'          => 'kunnathur',
            'name'        => 'Kunnathur',
            'count'       => 3,
            'label'       => 'Kunnathur – 3 properties',
            'description' => '3 properties • Near Kovilpalayam',
            'projects'    => [
                'supreme-happy-nest-kunnathur',
                'indra-nagar-kunnathur',
                'vinayaka-garden-kunnathur',
            ],
        ],
        'narasimhanaickenpalayam' => [
            'id'          => 'narasimhanaickenpalayam',
            'name'        => 'Narasimhanaickenpalayam',
            'count'       => 1,
            'label'       => 'Narasimhanaickenpalayam – 1 property',
            'description' => '1 property • Plots & 2BHK Houses',
            'projects'    => [
                'urban-nest-narasimhanaickenpalayam',
            ],
        ],
        'ganeshpuram' => [
            'id'          => 'ganeshpuram',
            'name'        => 'Ganeshpuram',
            'count'       => 2,
            'label'       => 'Ganeshpuram – 2 properties',
            'description' => '2 properties • Gated Villa Plots',
            'projects'    => [
                'royal-village-ganeshpuram',
                'aishwaryam-grande-ganeshpuram',
            ],
        ],
        'ponnegounden-pudur' => [
            'id'          => 'ponnegounden-pudur',
            'name'        => 'Ponnegounden pudur',
            'count'       => 1,
            'label'       => 'Ponnegounden pudur – 1 property',
            'description' => '1 property • Plots & 2BHK Houses',
            'projects'    => [
                'supreme-garden-phase-ponnegounden-pudur',
            ],
        ],
        'annur' => [
            'id'          => 'annur',
            'name'        => 'Annur',
            'count'       => 4,
            'label'       => 'Annur – 4 properties',
            'description' => '4 properties • DTCP & Organised Layouts',
            'projects'    => [
                'velan-dream-city-annur',
                'prestige-avenue-annur',
                'olympus-garden-annur',
                'dream-town-annur',
            ],
        ],
        'thennampalayam' => [
            'id'          => 'thennampalayam',
            'name'        => 'Thennampalayam',
            'count'       => 1,
            'label'       => 'Thennampalayam – 1 property',
            'description' => '1 property • DTCP & RERA Approved Plots',
            'projects'    => [
                'grand-town-thennampalayam',
            ],
        ],
        'thudiyalur' => [
            'id'          => 'thudiyalur',
            'name'        => 'Thudiyalur',
            'count'       => 3,
            'label'       => 'Thudiyalur – 3 properties',
            'description' => '3 properties • Mettupalayam Road Corridor',
            'projects'    => [
                'park-trinity-thudiyalur',
                'park-central-thudiyalur',
                'park-meadows-thudiyalur',
            ],
        ],
        'athipalayam' => [
            'id'          => 'athipalayam',
            'name'        => 'Athipalayam',
            'count'       => 1,
            'label'       => 'Athipalayam – 1 property',
            'description' => '1 property • 11-Acre Plotted Community',
            'projects'    => [
                'park-town-athipalayam',
            ],
        ],
    ];
}

/**
 * Reusable static dataset of all 23 Dream Villa Makers projects extracted from https://www.dreamvillamakers.com/ .
 * Missing website metrics (exact plot dimensions / brochure download URL) are clearly marked rather than invented.
 *
 * @return array<string,array<string,mixed>>
 */
function sk_wa_dvm_projects(): array {
    return [
        // 1. Kovilpalayam (4)
        'royal-dream-city-kovilpalayam' => [
            'id'            => 'royal-dream-city-kovilpalayam',
            'name'          => 'Royal Dream City',
            'location_id'   => 'kovilpalayam',
            'location_name' => 'Kovilpalayam',
            'property_type' => 'Residential Plots',
            'land_area'     => '4 acres with 80 residential plots',
            'plot_sizes'    => 'Sample Test Data: 1.5 - 5 Cents (exact plot dimensions on request)',
            'starting_price'=> 'On request from Dream Villa Makers (website listing does not publish unit price)',
            'approval'      => 'Verify DTCP/title approval documents directly with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request PDF brochure via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/royal-dream-city-kovilpalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/4d5a2a9dbcd2da2ec4512bd8db61406b.png',
            'description'   => 'Royal Dream City is a residential plotted development in Kovilpalayam, Coimbatore, spread across 4 acres with 80 residential plots and connectivity towards Sathy Road, NH 948, Saravanampatti, Thudiyalur, and Kalapatti.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Children\'s Play Area', 'EB Connection', 'Drainage', 'Water Connection'],
            'landmarks'     => ['KV Matriculation School (3 km)', 'Adithya Public School (4.5 km)', 'Indian Public School (TIPS) (5.0 km)', 'Adithya Engineering College (5.0 km)', 'SNS College of Technology (5.6 km)', 'KMCH Hospital (3.0 km)'],
        ],
        'gem-field-kovilpalayam' => [
            'id'            => 'gem-field-kovilpalayam',
            'name'          => 'Gem Field',
            'location_id'   => 'kovilpalayam',
            'location_name' => 'Kovilpalayam',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Multiple residential plot options (verify dimensions)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'Verify DTCP/title approval documents directly with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/gem-field-kovilpalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/ba0bf6bcacbb1e0c2271df25f3d1bf68.png',
            'description'   => 'Gem Field is a residential plotted development in Kovilpalayam, Coimbatore, combining clearly defined residential plots with internal infrastructure and shared facilities for home construction.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Children\'s Play Area', 'EB Connection', 'Drainage', 'Water Connection'],
            'landmarks'     => ['KV Matriculation School (2.5 km)', 'Adithya Public School (4 km)', 'Indian Public School (TIPS) (5 km)', 'Adithya Engineering College (4.5 km)', 'SNS College of Technology (6 km)', 'KMCH Hospital'],
        ],
        'vetrivel-avenue-kovilpalayam' => [
            'id'            => 'vetrivel-avenue-kovilpalayam',
            'name'          => 'Vetrivel Avenue',
            'location_id'   => 'kovilpalayam',
            'location_name' => 'Kovilpalayam',
            'property_type' => 'Residential Plots & 2BHK Houses',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Residential Plots & Ready 2BHK House options',
            'starting_price'=> '₹9.99 Lakh per Cent (Residential Plots) & ₹60 Lakh (2BHK Houses)',
            'approval'      => 'Verify approval & documentation with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/vetrivel-avenue-kovilpalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/5f87e30009d312cb142c3478b4ed4a05.png',
            'description'   => 'Vetrivel Avenue is a residential development in Kovilpalayam, Coimbatore, offering both residential plots for custom home building and ready 2BHK houses.',
            'amenities'     => ['Residential Plots & 2BHK Homes', 'Internal Road Access', 'Utility & Electricity Provisions'],
            'landmarks'     => ['Kovai Vidyashram (2.1 km)', 'The Indian Public School (5 km)', 'Adithya Institute of Technology (2.8 km)', 'Info Institute of Engineering (3.2 km)', 'SNS College of Technology (7.0 km)', 'KMCH Hospital (8 km)'],
        ],
        'royal-castle-kovilpalayam' => [
            'id'            => 'royal-castle-kovilpalayam',
            'name'          => 'Royal Castle',
            'location_id'   => 'kovilpalayam',
            'location_name' => 'Kovilpalayam',
            'property_type' => 'Residential Plots (Gated Community)',
            'land_area'     => 'Located on Karuvalur Road, Kovilpalayam (area not specified on website)',
            'plot_sizes'    => 'Sample Test Data: Gated residential plot options (exact dimensions on request)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP Approved (verify DTCP number/docs before booking)',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/royal-castle-kovilpalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/da2867a7f7d274d264266b7608f8c5af.png',
            'description'   => 'Royal Castle is a DTCP-approved gated-community residential plotted development located on Karuvalur Road in Kovilpalayam, Coimbatore.',
            'amenities'     => ['Wide Tar Road', 'Street Lighting', 'CCTV Camera', 'Landscape Garden', 'Children\'s Play Area', '24/7 Security'],
            'landmarks'     => ['Adithya Vidyasram School (2.1 km)', 'SMS Vellappan Matric School (3.8 km)', 'Adithya Institute of Technology (2.8 km)', 'Info Institute of Engineering (3.2 km)', 'SNS College of Technology (7.0 km)'],
        ],

        // 2. Kurumbapalayam (2)
        'royal-varishtaa-kurumbapalayam' => [
            'id'            => 'royal-varishtaa-kurumbapalayam',
            'name'          => 'Royal Varishtaa',
            'location_id'   => 'kurumbapalayam',
            'location_name' => 'Kurumbapalayam',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: 1.5 - 5 Cents residential plot options',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP & RERA Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/royal-varishtaa-kurumbapalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/3a768b5c1da63e1f255aab01354e7833.jpg',
            'description'   => 'Royal Varishtaa is a DTCP & RERA approved residential plotted development in Kurumbapalayam, Coimbatore, connected to Sathy Road, Kovilpalayam, and Saravanampatti.',
            'amenities'     => ['Grand Arch', 'Wide Tar Road', 'EB Connection', 'Water Connection', 'Park', 'Turf', 'Pickleball Court', 'Street Light'],
            'landmarks'     => ['KV Matriculation Hr Sec School (2 km)', 'Adithya Public Matriculation School (3 km)', 'Info College of Engineering (3.5 km)', 'Aditya College of Arts & Science (6 km)', 'KMCH Kovilpalayam (2 km)'],
        ],
        'subiksham-grande-kurumbapalayam' => [
            'id'            => 'subiksham-grande-kurumbapalayam',
            'name'          => 'Subiksham Grande',
            'location_id'   => 'kurumbapalayam',
            'location_name' => 'Kurumbapalayam',
            'property_type' => 'Residential Plots (Gated Community)',
            'land_area'     => 'Approx. 500 metres from Sathy Main Road',
            'plot_sizes'    => 'Sample Test Data: Gated residential plot options (details on request)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP & RERA Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/subiksham-grande-kurumbapalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/0312ef1688c6fdf9012ff8abd6330e1e.png',
            'description'   => 'Subiksham Grande is a DTCP & RERA approved gated-community plotted development in Kurumbapalayam, located approx. 500 metres from Sathy Main Road.',
            'amenities'     => ['Children\'s Play Area', 'Walking Track', 'Multi-Sport Turf', 'EB & Street Lights', 'Drainage System', '24x7 Security', 'CCTV Surveillance', 'Plantation'],
            'landmarks'     => ['KV Matriculation Hr Sec School (4 km)', 'Adithya Public Matriculation School (3 km)', 'Info College of Engineering (1.8 km)', 'Aditya College of Arts & Science (3.4 km)', 'Asian College of Engineering (4.9 km)'],
        ],

        // 3. Kariyampalayam (1)
        'royal-gateway-kariyampalayam' => [
            'id'            => 'royal-gateway-kariyampalayam',
            'name'          => 'Royal Gateway',
            'location_id'   => 'kariyampalayam',
            'location_name' => 'Kariyampalayam',
            'property_type' => 'Residential Plots (Gated Community)',
            'land_area'     => '17 acres with 255 residential plots',
            'plot_sizes'    => 'Sample Test Data: 1.5 - 5+ Cents across 255 gated plots',
            'starting_price'=> '₹6.25 Lakhs per Cent',
            'approval'      => 'DTCP Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/royal-gateway-kariyampalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/9a30885713ba3e26ed125199a052e258.png',
            'description'   => 'Royal Gateway is a DTCP-approved 17-acre gated residential plotted development in Kariyampalayam, Coimbatore, comprising 255 planned residential plots.',
            'amenities'     => ['Entrance Arch', 'Security', 'Compound Wall', 'EB Connection', 'Drainage', 'Water Connection', 'Children\'s Play Area'],
            'landmarks'     => ['Vidyaa Vikas International CBSE School (2.5 km)', 'Vidyaa Vikas Matric Hr Sec School (3 km)', 'Govt Hr Sec School Karamadai (5 km)', 'KG Hospital (10 km)', 'Coimbatore Airport (20 km)'],
        ],

        // 4. Kunnathur (3)
        'supreme-happy-nest-kunnathur' => [
            'id'            => 'supreme-happy-nest-kunnathur',
            'name'          => 'Supreme Happy Nest',
            'location_id'   => 'kunnathur',
            'location_name' => 'Kunnathur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Residential plot options (exact sizes on request)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'Verify DTCP/title documentation with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/supreme-happy-nest-kunnathur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/69f8d30b47d19ebf5c096ad5d1d08607.png',
            'description'   => 'Supreme Happy Nest is a residential plotted development in Kunnathur, Coimbatore, equipped with compound wall, wide internal roads, water, EB, and street lights.',
            'amenities'     => ['Entrance Arch', 'Compound Wall', 'Wide Internal Roads', 'Water Connection', 'EB Connection', 'Street Lights'],
            'landmarks'     => ['Sri Bharathi Matriculation Hr Sec School (4.9 km)', 'Kovai Vidyashram (6 km)', 'KMCH Hospital (6 km)', 'Multispeciality Hospital Ganesapuram (8 km)'],
        ],
        'indra-nagar-kunnathur' => [
            'id'            => 'indra-nagar-kunnathur',
            'name'          => 'Indra Nagar',
            'location_id'   => 'kunnathur',
            'location_name' => 'Kunnathur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Residential plot sizes on request',
            'starting_price'=> 'From ₹8.9 Lakh - ₹9.2 Lakh per Cent',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/indra-nagar-kunnathur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/a4eacf9d6e1d22facef6c0dfbd0f3566.png',
            'description'   => 'Indra Nagar is a residential plot development in Kunnathur near Kovilpalayam, Coimbatore, featuring wide tar roads, solar street lights, compound wall, and utility connections.',
            'amenities'     => ['Wide Tar Roads', 'Solar Street Lights', 'EB Connection', 'Water Connection', 'Compound Wall'],
            'landmarks'     => ['Kovai Vidyashram (3 km)', 'Sri Bharathi Matriculation School (3.5 km)', 'St. Antony\'s Hr Sec School (4.5 km)', 'The Indian Public School (5 km)', 'KMCH Hospital (6 km)', 'Royal Care Hospital (8 km)'],
        ],
        'vinayaka-garden-kunnathur' => [
            'id'            => 'vinayaka-garden-kunnathur',
            'name'          => 'Vinayaka Garden',
            'location_id'   => 'kunnathur',
            'location_name' => 'Kunnathur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Custom plot sizes on request',
            'starting_price'=> '₹7.25 Lakhs per Cent',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/vinayaka-garden-kunnathur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/c07e40f2b633ba030b363ff2511ce665.png',
            'description'   => 'Vinayaka Garden is a residential plotted development in an established Kunnathur neighbourhood, Coimbatore, with compound wall, drainage, street lights, and water connection.',
            'amenities'     => ['Compound Wall', 'Street Lights', 'Drainage', 'Water Connection'],
            'landmarks'     => ['Kovai Vidyashram (4 km)', 'Sri Bharathi Matriculation School (5 km)', 'The Indian Public School (6 km)', 'Info Institute of Engineering (5 km)', 'Adithya Institute of Technology (7 km)'],
        ],

        // 5. Narasimhanaickenpalayam (1)
        'urban-nest-narasimhanaickenpalayam' => [
            'id'            => 'urban-nest-narasimhanaickenpalayam',
            'name'          => 'Urban Nest',
            'location_id'   => 'narasimhanaickenpalayam',
            'location_name' => 'Narasimhanaickenpalayam',
            'property_type' => 'Residential Plots & 2BHK Houses',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Plots & Ready 2BHK Homes available',
            'starting_price'=> '₹11.5 Lakh per Cent (Plots) & approx. ₹60 Lakh (2BHK Houses)',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/urban-nest-narasimhanaickenpalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/b1cab5e024c8cac8e9c567280ebf5590.png',
            'description'   => 'Urban Nest is a gated residential development in Narasimhanaickenpalayam, Coimbatore, offering both residential plots and 2BHK houses.',
            'amenities'     => ['Gated Community Setting', 'Wide Internal Roads', 'Street Lighting', 'Drainage System', 'Water Connection', 'EB Connection', 'Children\'s Play Area'],
            'landmarks'     => ['Excel Matriculation Hr Sec School (1 km)', 'Ideal Matric Schools (1 km)', 'Crayons Public Schools (4 km)', 'Dr. Dasarathan International School (5 km)', 'SNS College of Engineering (4 km)'],
        ],

        // 6. Ganeshpuram (2)
        'royal-village-ganeshpuram' => [
            'id'            => 'royal-village-ganeshpuram',
            'name'          => 'Royal Village',
            'location_id'   => 'ganeshpuram',
            'location_name' => 'Ganeshpuram',
            'property_type' => 'DTCP Villa Plots / Residential Plots',
            'land_area'     => 'Approx. 45 acres gated community',
            'plot_sizes'    => 'Sample Test Data: Villa plot options across 45-acre township',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP Approved (verify layout approval number before purchase)',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/royal-village-ganeshpuram',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/b25c42eea84a7208ee901413c0f005ff.png',
            'description'   => 'Royal Village is a 45-acre DTCP-approved gated villa plot community in Ganeshpuram, Coimbatore, planned for families designing custom homes.',
            'amenities'     => ['45-Acre Gated Community', 'Internal Road Network', 'Essential Residential Utilities'],
            'landmarks'     => ['Adithya Vidyasram School (2.1 km)', 'SMS Vellappan Matric School (3.8 km)', 'Adithya Institute of Technology (2.8 km)', 'Info Institute of Engineering (3.2 km)', 'KG Hospital Saravanampatti Unit (6.5 km)'],
        ],
        'aishwaryam-grande-ganeshpuram' => [
            'id'            => 'aishwaryam-grande-ganeshpuram',
            'name'          => 'Aishwaryam Grande',
            'location_id'   => 'ganeshpuram',
            'location_name' => 'Ganeshpuram',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Custom residential plot options',
            'starting_price'=> '₹6.15 Lakhs per Cent',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/aishwaryam-grande-ganeshpuram',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/c491210f2bab5f3743c9b3a97c467e90.png',
            'description'   => 'Aishwaryam Grande is a residential plotted development in Ganeshpuram, Coimbatore, with wide tar roads, Athikadavu water supply, 24/7 security, tree plantation, and play area.',
            'amenities'     => ['Entrance Arch', 'Compound Wall', 'Street Light', 'Wide Tar Road', '24/7 Security Service', 'Tree Plantation', 'Athikadavu Water Supply', 'Children\'s Play Area'],
            'landmarks'     => ['Kovai Vidyashram (4 km)', 'The Indian Public School (4.9 km)', 'Info Institute of Engineering (6 km)', 'TIPS Global Institution (6.6 km)', 'Adithya Institute of Technology (7 km)', 'KMCH Hospital (5 km)'],
        ],

        // 7. Ponnegounden pudur (1)
        'supreme-garden-phase-ponnegounden-pudur' => [
            'id'            => 'supreme-garden-phase-ponnegounden-pudur',
            'name'          => 'Supreme Garden Phase 2',
            'location_id'   => 'ponnegounden-pudur',
            'location_name' => 'Ponnegounden pudur',
            'property_type' => 'Residential Plots & 2BHK Houses',
            'land_area'     => 'Between Avinashi Road corridor & Sathy Road corridor',
            'plot_sizes'    => 'Sample Test Data: Plots & Ready 2BHK House options',
            'starting_price'=> '₹5.85 Lakh per Cent (Plots) & ₹35 Lakh (2BHK Houses)',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/supreme-garden-phase-ponnegounden-pudur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/93ee993b7fb3e33cb8bf437cd5c89598.png',
            'description'   => 'Supreme Garden Phase 2 is a residential development in Ponnegoundenpudur, Coimbatore, between Avinashi Road (Arasur) and Sathy Road (Kovilpalayam), offering both plots and 2BHK houses.',
            'amenities'     => ['Residential Plots & 2BHK Houses', 'Corridor Connectivity (Avinashi & Sathy Roads)', 'Essential Utilities'],
            'landmarks'     => ['Kovai Vidyashram (5 km)', 'Adithya Institute of Technology (5 km)', 'The Indian Public School (8 km)', 'Info Institute of Engineering (8 km)'],
        ],

        // 8. Annur (4)
        'velan-dream-city-annur' => [
            'id'            => 'velan-dream-city-annur',
            'name'          => 'Velan Dream City',
            'location_id'   => 'annur',
            'location_name' => 'Annur',
            'property_type' => 'DTCP Villa Plots / Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: North & East facing residential villa plots',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/velan-dream-city-annur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/934a4a3faab644b4059879a915220b44.jpg',
            'description'   => 'Velan Dream City is a DTCP-approved villa plot community in Annur, Coimbatore, with North & East plots, solar street lights, community hall, 24/7 CCTV, and overhead water tank.',
            'amenities'     => ['North & East Plots', '24/7 CCTV', 'Children\'s Park', 'Community Hall', 'Solar Street Lights', 'Wide Tar Road', 'Overhead Water Tank', 'Drainage'],
            'landmarks'     => ['Adithya Institute of Technology (3 km)', 'Vivekam Matric Hr Sec School (4 km)', 'Sri Shakthi Institute of Engineering (4 km)', 'Sri Ragavendra Matric School (6 km)', 'SNS College of Technology (7.8 km)', 'Royal Care Hospital (12 km)'],
        ],
        'prestige-avenue-annur' => [
            'id'            => 'prestige-avenue-annur',
            'name'          => 'Prestige Avenue',
            'location_id'   => 'annur',
            'location_name' => 'Annur',
            'property_type' => 'Residential Plots',
            'land_area'     => '1,000+ residential plots across organised layout',
            'plot_sizes'    => 'Sample Test Data: Multiple plot sizes across 1,000+ plots',
            'starting_price'=> '₹3.99 Lakh per Cent',
            'approval'      => 'DTCP Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/prestige-avenue-annur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/67a9863ddb8fd5eba1e6859493471ee5.jpeg',
            'description'   => 'Prestige Avenue is a DTCP-approved plotted development in Annur, Coimbatore, offering more than 1,000 residential plots starting at ₹3.99 lakh per cent.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Tree Plantation', 'Children\'s Park', 'Wide Tar Road'],
            'landmarks'     => ['Annur Town Corridor', 'Sathyamangalam Road Access', 'Educational & Industrial Corridor in North Coimbatore'],
        ],
        'olympus-garden-annur' => [
            'id'            => 'olympus-garden-annur',
            'name'          => 'Olympus Garden',
            'location_id'   => 'annur',
            'location_name' => 'Annur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Not specified on website listing',
            'plot_sizes'    => 'Sample Test Data: Defined residential plot options',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'DTCP Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/olympus-garden-annur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/844e94454978d1d62ef29ec72f154d5f.png',
            'description'   => 'Olympus Garden is a DTCP-approved residential plotted development in Annur, Coimbatore, with entrance arch, compound wall, wide tar roads, street lights, and tree plantation.',
            'amenities'     => ['Entrance Arch', 'Compound Wall', 'Street Lights', 'Tree Plantation', 'Wide Tar Road', 'Drainage'],
            'landmarks'     => ['Adithya Vidyasram School (3 km)', 'Adithya Institute of Technology (3 km)', 'Vivekam Matric Hr Sec School (4 km)', 'Info Institute of Engineering (4 km)', 'Sri Shakthi Institute of Engineering (5.8 km)'],
        ],
        'dream-town-annur' => [
            'id'            => 'dream-town-annur',
            'name'          => 'Dream Town',
            'location_id'   => 'annur',
            'location_name' => 'Annur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Approx. 14 acres with 350 residential plots',
            'plot_sizes'    => 'Sample Test Data: Various plot dimensions across 350 plots',
            'starting_price'=> '₹4.25 Lakhs per Cent',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/dream-town-annur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/8ba83045ba4b627cff28414143b80441.png',
            'description'   => 'Dream Town is a 14-acre residential plotted development in Annur, Coimbatore, featuring 350 residential plots with 24/7 CCTV, children\'s park, wide tar roads, and drainage.',
            'amenities'     => ['Grand Entrance Arch', 'Wide Tar Road', 'Compound Wall', '24/7 CCTV', 'Children\'s Park', 'Street Lights', 'Drainage', 'Water Connection'],
            'landmarks'     => ['Annur - Coimbatore Corridor', 'Nearby Schools & Colleges around Annur & Kovilpalayam'],
        ],

        // 9. Thennampalayam (1)
        'grand-town-thennampalayam' => [
            'id'            => 'grand-town-thennampalayam',
            'name'          => 'Grand Town',
            'location_id'   => 'thennampalayam',
            'location_name' => 'Thennampalayam',
            'property_type' => 'DTCP Villa Plots / Residential Plots',
            'land_area'     => 'Approx. 9.95 acres (Thennampalayam, Chennappachettipudur)',
            'plot_sizes'    => 'Sample Test Data: Villa plot options across 9.95-acre layout',
            'starting_price'=> '₹5.9 Lakhs per Cent',
            'approval'      => 'DTCP & RERA Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/grand-town-thennampalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/6aa578bec47dc4f62cff38a2c9fab279.png',
            'description'   => 'Grand Town by Dream Villa Makers is a DTCP & RERA approved 9.95-acre residential plotted community in Thennampalayam, Chennappachettipudur, Coimbatore, complete with tennis court and play area.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Children\'s Play Area', 'Tennis Court', 'EB Connection', 'Drainage', 'Water Connection'],
            'landmarks'     => ['Sri Vivekanandha Public School (2 km)', 'Yellow Train School (3 km)', 'Ranjan Medical Centre Hospital (3 km)', 'Royal Care Super Speciality Hospital (5 km)', 'American Oncology Institute (6 km)'],
        ],

        // 10. Thudiyalur (3)
        'park-trinity-thudiyalur' => [
            'id'            => 'park-trinity-thudiyalur',
            'name'          => 'Park Trinity',
            'location_id'   => 'thudiyalur',
            'location_name' => 'Thudiyalur',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Vattamalaipalayam (opposite Ramakrishna Engineering College, ~4 km from Thudiyalur)',
            'plot_sizes'    => 'Sample Test Data: Prime urban plot dimensions on request',
            'starting_price'=> '₹13.99 Lakh per Cent',
            'approval'      => 'DTCP & RERA Approved',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/park-trinity-thudiyalur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/6df52e862157ff472fdd6069c69f26a0.png',
            'description'   => 'Park Trinity is a DTCP & RERA approved residential plotted development in Vattamalaipalayam, opposite Ramakrishna Engineering College (~4 km from Thudiyalur), Coimbatore.',
            'amenities'     => ['Wide Tar Road', 'Street Lights', 'Tree Plantation', 'Water Connection', 'EB Connection'],
            'landmarks'     => ['Manchester International School (3 km)', 'Adithya International School (4 km)', 'SNS Fingerprint School (4 km)', 'Vivekam CBSE School (4 km)', 'Coimbatore Public School (5 km)', 'Kumaraguru College of Technology'],
        ],
        'park-central-thudiyalur' => [
            'id'            => 'park-central-thudiyalur',
            'name'          => 'Park Central',
            'location_id'   => 'thudiyalur',
            'location_name' => 'Thudiyalur',
            'property_type' => 'Residential Plots',
            'land_area'     => '1 acre with 32 residential plots (NGGO Colony, Thudiyalur)',
            'plot_sizes'    => 'Sample Test Data: 32 boutique residential plots (sizes on request)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'Verify DTCP/title documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/park-central-thudiyalur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/774c6fb1f7737dd292a32739c0c3e78d.png',
            'description'   => 'Park Central is an exclusive 1-acre plotted development with 32 residential plots in NGGO Colony, Thudiyalur, well connected to Mettupalayam Road and Saravanampatti.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Children\'s Play Area', 'EB Connection', 'Drainage', 'Water Connection'],
            'landmarks'     => ['Kumaraguru College of Technology (4 km)', 'Adithya International School (4.3 km)', 'Coimbatore Public School (4.8 km)', 'Manchester International School (6 km)', 'SNS College of Technology (6 km)', 'Ramakrishna Engineering College'],
        ],
        'park-meadows-thudiyalur' => [
            'id'            => 'park-meadows-thudiyalur',
            'name'          => 'Park Meadows',
            'location_id'   => 'thudiyalur',
            'location_name' => 'Thudiyalur',
            'property_type' => 'Residential Plots',
            'land_area'     => '3.5 acres with 60 residential plots',
            'plot_sizes'    => 'Sample Test Data: 60 residential plot options (sizes on request)',
            'starting_price'=> 'On request from Dream Villa Makers',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/park-meadows-thudiyalur',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/7b072cbeb9c16ea62312bb8310b1b533.png',
            'description'   => 'Park Meadows is a 3.5-acre plotted community near Thudiyalur with 60 residential plots and easy access to Mettupalayam Road, NGGO Colony, and Saravanampatti.',
            'amenities'     => ['Grand Entrance Arch', 'Compound Wall', 'Children\'s Play Area', 'EB Connection', 'Drainage', 'Water Connection'],
            'landmarks'     => ['Ramakrishna Engineering College (3.5 km)', 'Manchester International School (5 km)', 'Kumaraguru College of Technology (5.5 km)', 'Vivekam CBSE School (5.6 km)', 'Coimbatore Public School (7 km)'],
        ],

        // 11. Athipalayam (1)
        'park-town-athipalayam' => [
            'id'            => 'park-town-athipalayam',
            'name'          => 'Park Town',
            'location_id'   => 'athipalayam',
            'location_name' => 'Athipalayam',
            'property_type' => 'Residential Plots',
            'land_area'     => 'Approx. 11 acres in two phases',
            'plot_sizes'    => 'Sample Test Data: Planned plot sizes across Phase 1 & Phase 2',
            'starting_price'=> '₹11 Lakhs per Cent',
            'approval'      => 'Verify layout approval documents with Dream Villa Makers',
            'brochure'      => 'Not published on web page (request via Sales Team)',
            'url'           => 'https://www.dreamvillamakers.com/property-detail/park-town-athipalayam',
            'image_url'     => 'https://www.dreamvillamakers.com/assets/images/property/c80edd2a1e96fc9c25ce2b03f5306f7c.png',
            'description'   => 'Park Town is an 11-acre two-phase residential plotted development in Athipalayam, Coimbatore, featuring parks, garden, recreational turf, closed drainage, and CCTV surveillance.',
            'amenities'     => ['Grand Entrance Arch', 'Children\'s Play Area', 'Park & Landscaped Garden', 'Recreational Turf', 'Closed Drainage System', 'Wide Internal Roads', 'CCTV Surveillance'],
            'landmarks'     => ['Adithya International School', 'SNS Fingerprint School', 'Vivekam CBSE School', 'Manchester International School', 'Kumaraguru College of Technology', 'SNS College of Technology'],
        ],
    ];
}

/**
 * Resolve a location by id/slug or human name (case-insensitive).
 *
 * @return array<string,mixed>|null
 */
function sk_wa_dvm_get_location(string $idOrName): ?array {
    $needle = strtolower(trim($idOrName));
    if ($needle === '') {
        return null;
    }
    $locs = sk_wa_dvm_locations();
    if (isset($locs[$needle])) {
        return $locs[$needle];
    }
    foreach ($locs as $loc) {
        if (strtolower($loc['name']) === $needle || strtolower($loc['label']) === $needle) {
            return $loc;
        }
    }
    return null;
}

/**
 * Reusable location-to-project lookup: returns ONLY projects belonging to $locationId.
 *
 * @return list<array<string,mixed>>
 */
function sk_wa_dvm_projects_by_location(string $locationId): array {
    $loc = sk_wa_dvm_get_location($locationId);
    if (!$loc) {
        return [];
    }
    $all = sk_wa_dvm_projects();
    $out = [];
    foreach ($loc['projects'] as $pid) {
        if (isset($all[$pid]) && $all[$pid]['location_id'] === $loc['id']) {
            $out[] = $all[$pid];
        }
    }
    return $out;
}

/**
 * Resolve single project by slug/id or name (optionally constrained to a location).
 *
 * @return array<string,mixed>|null
 */
function sk_wa_dvm_get_project(string $projectIdOrName, string $locationId = ''): ?array {
    $needle = strtolower(trim($projectIdOrName));
    if ($needle === '') {
        return null;
    }
    $all = sk_wa_dvm_projects();
    if (isset($all[$needle])) {
        $p = $all[$needle];
        if ($locationId !== '') {
            $loc = sk_wa_dvm_get_location($locationId);
            if ($loc && $p['location_id'] !== $loc['id']) {
                return null;
            }
        }
        return $p;
    }
    foreach ($all as $p) {
        if (strtolower($p['name']) === $needle) {
            if ($locationId !== '') {
                $loc = sk_wa_dvm_get_location($locationId);
                if ($loc && $p['location_id'] !== $loc['id']) {
                    return null;
                }
            }
            return $p;
        }
    }
    return null;
}

/**
 * Tiny valid 1x1 emerald JPEG in raw base64 (for Flow JSON __example__ & offline fallback).
 */
function sk_wa_dvm_fallback_jpeg_base64(): string {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
        $im = imagecreatetruecolor(320, 180);
        $bg = imagecolorallocate($im, 16, 185, 129);
        $box = imagecolorallocate($im, 6, 95, 70);
        imagefill($im, 0, 0, $bg);
        imagefilledrectangle($im, 12, 12, 307, 167, $box);
        ob_start();
        imagejpeg($im, null, 70);
        $bytes = (string)ob_get_clean();
        imagedestroy($im);
        if ($bytes !== '') {
            $cached = base64_encode($bytes);
            return $cached;
        }
    }
    // Minimal 1x1 JPEG
    $cached = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    return $cached;
}

/**
 * Fetch, resize (~480x270 JPEG <= 45 KB), cache, and return raw Base64 (no data: prefix) for Flow Image component.
 */
function sk_wa_dvm_project_image_base64(string $imageUrl, string $projectSlug = 'project'): string {
    $safeSlug = preg_replace('/[^a-z0-9_-]+/i', '_', $projectSlug) ?: 'project';
    $cacheDir = FCPATH . 'assets/uploads/dvm_cache/';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0775, true);
    }
    $cachePath = $cacheDir . $safeSlug . '.jpg';
    if (is_file($cachePath) && filesize($cachePath) > 400 && filesize($cachePath) < 120000) {
        $raw = @file_get_contents($cachePath);
        if (is_string($raw) && $raw !== '') {
            return base64_encode($raw);
        }
    }
    if ($imageUrl !== '' && function_exists('curl_init') && !defined('PHPUNIT_RUNNING')) {
        $ch = curl_init($imageUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ]);
        $imgData = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($imgData) && $imgData !== '' && $httpCode < 400 && function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($imgData);
            if ($src !== false) {
                $sw = imagesx($src);
                $sh = imagesy($src);
                $tw = 480;
                $th = max(180, (int)round($sh * ($tw / max(1, $sw))));
                $dst = imagecreatetruecolor($tw, $th);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $sw, $sh);
                ob_start();
                imagejpeg($dst, null, 72);
                $jpeg = (string)ob_get_clean();
                imagedestroy($dst);
                imagedestroy($src);
                if ($jpeg !== '') {
                    @file_put_contents($cachePath, $jpeg);
                    return base64_encode($jpeg);
                }
            }
        }
    }
    return sk_wa_dvm_fallback_jpeg_base64();
}

/**
 * Location data-source array shaped for WhatsApp Flow RadioButtonsGroup (title <= 30 chars).
 *
 * @return list<array{id:string,title:string,description:string}>
 */
function sk_wa_dvm_location_options(): array {
    $out = [];
    foreach (sk_wa_dvm_locations() as $loc) {
        $unit = $loc['count'] === 1 ? 'property' : 'properties';
        $out[] = [
            'id'          => $loc['id'],
            'title'       => substr($loc['name'], 0, 30),
            'description' => $loc['count'] . ' ' . $unit . ' in Coimbatore',
        ];
    }
    return $out;
}

/**
 * Initial LOCATION_SELECT screen payload data (shared between INIT endpoint and navigate flow_action_data fallback).
 *
 * @return array{has_error:bool,error_message:string,locations:list<array{id:string,title:string,description:string}>}
 */
function sk_wa_dvm_initial_screen_data(string $error = ''): array {
    return [
        'has_error'     => $error !== '',
        'error_message' => $error !== '' ? $error : 'Please choose a location.',
        'locations'     => sk_wa_dvm_location_options(),
    ];
}

/**
 * Project data-source array strictly filtered to $locationId.
 *
 * @return list<array{id:string,title:string,description:string}>
 */
function sk_wa_dvm_project_options(string $locationId): array {
    $out = [];
    foreach (sk_wa_dvm_projects_by_location($locationId) as $p) {
        $bits = [$p['property_type']];
        if (stripos($p['starting_price'], 'On request') === false && $p['starting_price'] !== '') {
            $bits[] = $p['starting_price'];
        } elseif (stripos($p['land_area'], 'Not specified') === false && $p['land_area'] !== '') {
            $bits[] = $p['land_area'];
        }
        $desc = implode(' • ', $bits);
        $out[] = [
            'id'          => $p['id'],
            'title'       => substr($p['name'], 0, 30),
            'description' => substr($desc, 0, 280),
        ];
    }
    return $out;
}

/**
 * @return array<string,list<array{id:string,title:string}>>
 */
function sk_wa_dvm_enquiry_select_options(): array {
    return [
        'plot_size_options' => [
            ['id' => '600 - 900 sq.ft (1.5 - 2 Cents)', 'title' => '600 - 900 sq.ft (1.5-2 Cents)'],
            ['id' => '1000 - 1350 sq.ft (2.5 - 3 Cents)', 'title' => '1000 - 1350 sq.ft (2.5-3 Cts)'],
            ['id' => '1500 - 2200 sq.ft (3.5 - 5 Cents)', 'title' => '1500 - 2200 sq.ft (3.5-5 Cts)'],
            ['id' => '2200+ sq.ft / Corner Plot', 'title' => '2200+ sq.ft / Corner Plot'],
            ['id' => '2BHK Ready House Option', 'title' => '2BHK Ready House (If Avail)'],
        ],
        'budget_options' => [
            ['id' => 'Under ₹15 Lakhs', 'title' => 'Under ₹15 Lakhs'],
            ['id' => '₹15 Lakhs - ₹25 Lakhs', 'title' => '₹15 Lakhs - ₹25 Lakhs'],
            ['id' => '₹25 Lakhs - ₹40 Lakhs', 'title' => '₹25 Lakhs - ₹40 Lakhs'],
            ['id' => '₹40 Lakhs - ₹60 Lakhs', 'title' => '₹40 Lakhs - ₹60 Lakhs'],
            ['id' => '₹60 Lakhs & Above', 'title' => '₹60 Lakhs & Above'],
            ['id' => 'Flexible / Need Guidance', 'title' => 'Flexible / Need Guidance'],
        ],
        'purpose_options' => [
            ['id' => 'Investment', 'title' => 'Investment'],
            ['id' => 'Build a Home', 'title' => 'Build a Home'],
            ['id' => 'Future Investment', 'title' => 'Future Investment'],
            ['id' => 'Other', 'title' => 'Other'],
        ],
    ];
}

/**
 * Format rich readable Project Details screen data for Screen 3.
 *
 * @return array<string,mixed>
 */
function sk_wa_dvm_format_project_details_data(array $project, bool $includeImageBytes = true): array {
    $imgB64 = $includeImageBytes
        ? sk_wa_dvm_project_image_base64((string)($project['image_url'] ?? ''), (string)$project['id'])
        : sk_wa_dvm_fallback_jpeg_base64();

    $overview = "Location: {$project['location_name']}, Coimbatore\n"
        . "Property Type: {$project['property_type']}\n"
        . "Total Land Area: {$project['land_area']}\n"
        . "Plot Sizes: {$project['plot_sizes']}\n"
        . "Starting Price: {$project['starting_price']}\n"
        . "Approvals: {$project['approval']}\n\n"
        . $project['description'];

    $amenList = $project['amenities'] ? '• ' . implode("\n• ", $project['amenities']) : '• Standard layout utilities (contact team)';
    $nearList = $project['landmarks'] ? '• ' . implode("\n• ", $project['landmarks']) : '• Well connected around ' . $project['location_name'] . ', Coimbatore';
    $highlights = "Amenities:\n{$amenList}\n\n"
        . "Nearby Landmarks:\n{$nearList}\n\n"
        . "Brochure: {$project['brochure']}\n"
        . "Project Page: {$project['url']}\n"
        . "Contact: +91 89889 82030 | reachmr.karthick@gmail.com";

    return [
        'location_id'            => (string)$project['location_id'],
        'project_id'             => (string)$project['id'],
        'project_name'           => (string)$project['name'],
        'project_location_badge' => $project['location_name'] . ', Coimbatore',
        'has_image'              => $imgB64 !== '',
        'project_image'          => $imgB64,
        'project_overview'       => substr($overview, 0, 3800),
        'project_highlights'     => substr($highlights, 0, 3800),
    ];
}

/**
 * Complete 5-screen Flow JSON / builder definition for Dream Villa Makers.
 * Compatible with WhatsApp Flow JSON v7.0 + Data Exchange API v3.0.
 *
 * @return array<string,mixed>
 */
function sk_wa_dvm_flow_builder(): array {
    $locExample = array_slice(sk_wa_dvm_location_options(), 0, 3);
    $projExample = array_slice(sk_wa_dvm_project_options('kovilpalayam'), 0, 3);
    $selects = sk_wa_dvm_enquiry_select_options();
    $sampleProject = sk_wa_dvm_get_project('royal-dream-city-kovilpalayam');
    $detailsExample = sk_wa_dvm_format_project_details_data($sampleProject ?: [], false);

    $optionArraySchema = [
        'type'  => 'array',
        'items' => [
            'type'       => 'object',
            'properties' => [
                'id'          => ['type' => 'string'],
                'title'       => ['type' => 'string'],
                'description' => ['type' => 'string'],
            ],
        ],
    ];
    $simpleOptionArraySchema = [
        'type'  => 'array',
        'items' => [
            'type'       => 'object',
            'properties' => [
                'id'    => ['type' => 'string'],
                'title' => ['type' => 'string'],
            ],
        ],
    ];

    return [
        'version'          => '7.0',
        'data_api_version' => '3.0',
        'endpoint_uri'     => sk_wa_dvm_flow_endpoint_url(),
        'send_message'     => [
            'header' => 'Dream Villa Makers | Coimbatore',
            'body'   => "Looking for your dream residential plot in Coimbatore?\n\nSelect your preferred location to explore approved projects & register your enquiry.",
            'footer' => 'Dream Villa Makers | Coimbatore',
            'cta'    => 'Explore Properties',
            'screen' => 'LOCATION_SELECT',
        ],
        'routing_model'    => [
            'LOCATION_SELECT' => ['PROJECT_LIST'],
            'PROJECT_LIST'    => ['PROJECT_DETAILS', 'LOCATION_SELECT'],
            'PROJECT_DETAILS' => ['ENQUIRY_FORM', 'PROJECT_LIST'],
            'ENQUIRY_FORM'    => ['ENQUIRY_CONFIRM', 'PROJECT_DETAILS'],
            'ENQUIRY_CONFIRM' => [],
        ],
        'screens' => [
            // Screen 1 – Select Location
            [
                'id'              => 'LOCATION_SELECT',
                'title'           => 'Select Location',
                'terminal'        => false,
                'refresh_on_back' => true,
                'data'            => [
                    'has_error'     => ['type' => 'boolean', '__example__' => false],
                    'error_message' => ['type' => 'string', '__example__' => 'Please select a location.'],
                    'locations'     => array_merge($optionArraySchema, ['__example__' => $locExample]),
                ],
                'layout' => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        ['type' => 'TextHeading', 'text' => 'Explore Properties by Location'],
                        ['type' => 'TextBody', 'text' => 'Select your preferred location in Coimbatore to explore available residential projects.'],
                        [
                            'type'      => 'If',
                            'condition' => '${data.has_error}',
                            'then'      => [
                                ['type' => 'TextCaption', 'text' => '${data.error_message}'],
                            ],
                        ],
                        [
                            'type'     => 'Form',
                            'name'     => 'location_form',
                            'children' => [
                                [
                                    'type'        => 'RadioButtonsGroup',
                                    'name'        => 'location_id',
                                    'label'       => 'Coimbatore Locations (11 Areas)',
                                    'required'    => true,
                                    'data-source' => '${data.locations}',
                                ],
                                [
                                    'type'            => 'Footer',
                                    'label'           => 'View Projects',
                                    'on-click-action' => [
                                        'name'    => 'data_exchange',
                                        'payload' => [
                                            'screen_action' => 'select_location',
                                            'location_id'   => '${form.location_id}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Screen 2 – Projects by Selected Location
            [
                'id'              => 'PROJECT_LIST',
                'title'           => 'Select Project',
                'terminal'        => false,
                'refresh_on_back' => true,
                'data'            => [
                    'has_error'         => ['type' => 'boolean', '__example__' => false],
                    'error_message'     => ['type' => 'string', '__example__' => 'Please select a project.'],
                    'location_id'       => ['type' => 'string', '__example__' => 'kovilpalayam'],
                    'location_heading'  => ['type' => 'string', '__example__' => 'Projects in Kovilpalayam'],
                    'location_subtitle' => ['type' => 'string', '__example__' => 'Showing 4 residential properties in Kovilpalayam, Coimbatore.'],
                    'projects'          => array_merge($optionArraySchema, ['__example__' => $projExample]),
                ],
                'layout' => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        ['type' => 'TextHeading', 'text' => '${data.location_heading}'],
                        ['type' => 'TextBody', 'text' => '${data.location_subtitle}'],
                        [
                            'type'      => 'If',
                            'condition' => '${data.has_error}',
                            'then'      => [
                                ['type' => 'TextCaption', 'text' => '${data.error_message}'],
                            ],
                        ],
                        [
                            'type'            => 'EmbeddedLink',
                            'text'            => 'Change Location',
                            'on-click-action' => [
                                'name'    => 'data_exchange',
                                'payload' => [
                                    'screen_action' => 'back_to_locations',
                                    'location_id'   => '${data.location_id}',
                                ],
                            ],
                        ],
                        [
                            'type'     => 'Form',
                            'name'     => 'project_form',
                            'children' => [
                                [
                                    'type'        => 'RadioButtonsGroup',
                                    'name'        => 'project_id',
                                    'label'       => 'Available Projects',
                                    'required'    => true,
                                    'data-source' => '${data.projects}',
                                ],
                                [
                                    'type'            => 'Footer',
                                    'label'           => 'View Project',
                                    'on-click-action' => [
                                        'name'    => 'data_exchange',
                                        'payload' => [
                                            'screen_action' => 'select_project',
                                            'location_id'   => '${data.location_id}',
                                            'project_id'    => '${form.project_id}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Screen 3 – Project Details
            [
                'id'              => 'PROJECT_DETAILS',
                'title'           => 'Project Details',
                'terminal'        => false,
                'refresh_on_back' => true,
                'data'            => [
                    'location_id'            => ['type' => 'string', '__example__' => 'kovilpalayam'],
                    'project_id'             => ['type' => 'string', '__example__' => 'royal-dream-city-kovilpalayam'],
                    'project_name'           => ['type' => 'string', '__example__' => (string)$detailsExample['project_name']],
                    'project_location_badge' => ['type' => 'string', '__example__' => (string)$detailsExample['project_location_badge']],
                    'has_image'              => ['type' => 'boolean', '__example__' => true],
                    'project_image'          => ['type' => 'string', '__example__' => (string)$detailsExample['project_image']],
                    'project_overview'       => ['type' => 'string', '__example__' => (string)$detailsExample['project_overview']],
                    'project_highlights'     => ['type' => 'string', '__example__' => (string)$detailsExample['project_highlights']],
                ],
                'layout' => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        ['type' => 'TextHeading', 'text' => '${data.project_name}'],
                        ['type' => 'TextSubheading', 'text' => '${data.project_location_badge}'],
                        [
                            'type'      => 'If',
                            'condition' => '${data.has_image}',
                            'then'      => [
                                [
                                    'type'       => 'Image',
                                    'src'        => '${data.project_image}',
                                    'alt-text'   => '${data.project_name}',
                                    'scale-type' => 'cover',
                                    'height'     => 180,
                                ],
                            ],
                        ],
                        ['type' => 'TextBody', 'text' => '${data.project_overview}'],
                        ['type' => 'TextBody', 'text' => '${data.project_highlights}'],
                        [
                            'type'            => 'EmbeddedLink',
                            'text'            => 'Back to Projects',
                            'on-click-action' => [
                                'name'    => 'data_exchange',
                                'payload' => [
                                    'screen_action' => 'back_to_projects',
                                    'location_id'   => '${data.location_id}',
                                ],
                            ],
                        ],
                        [
                            'type'            => 'Footer',
                            'label'           => 'Enquire Now',
                            'on-click-action' => [
                                'name'    => 'data_exchange',
                                'payload' => [
                                    'screen_action' => 'open_enquiry',
                                    'location_id'   => '${data.location_id}',
                                    'project_id'    => '${data.project_id}',
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Screen 4 – Customer Enquiry Form
            [
                'id'              => 'ENQUIRY_FORM',
                'title'           => 'Register Your Interest',
                'terminal'        => false,
                'refresh_on_back' => true,
                'data'            => [
                    'has_error'          => ['type' => 'boolean', '__example__' => false],
                    'error_message'      => ['type' => 'string', '__example__' => 'Please enter a valid 10-digit mobile number.'],
                    'location_id'        => ['type' => 'string', '__example__' => 'kovilpalayam'],
                    'project_id'         => ['type' => 'string', '__example__' => 'royal-dream-city-kovilpalayam'],
                    'preferred_location' => ['type' => 'string', '__example__' => 'Kovilpalayam'],
                    'selected_project'   => ['type' => 'string', '__example__' => 'Royal Dream City'],
                    'init_full_name'     => ['type' => 'string', '__example__' => ''],
                    'init_mobile_number' => ['type' => 'string', '__example__' => ''],
                    'init_email'         => ['type' => 'string', '__example__' => ''],
                    'plot_size_options'  => array_merge($simpleOptionArraySchema, ['__example__' => $selects['plot_size_options']]),
                    'budget_options'     => array_merge($simpleOptionArraySchema, ['__example__' => $selects['budget_options']]),
                    'purpose_options'    => array_merge($simpleOptionArraySchema, ['__example__' => $selects['purpose_options']]),
                ],
                'layout' => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        ['type' => 'TextHeading', 'text' => 'Register Your Interest'],
                        ['type' => 'TextBody', 'text' => 'Please provide your basic details. Our property team will contact you shortly.'],
                        [
                            'type'      => 'If',
                            'condition' => '${data.has_error}',
                            'then'      => [
                                ['type' => 'TextCaption', 'text' => '${data.error_message}'],
                            ],
                        ],
                        [
                            'type'        => 'Form',
                            'name'        => 'enquiry_form',
                            'init-values' => [
                                'full_name'          => '${data.init_full_name}',
                                'mobile_number'      => '${data.init_mobile_number}',
                                'email'              => '${data.init_email}',
                                'preferred_location' => '${data.preferred_location}',
                                'selected_project'   => '${data.selected_project}',
                            ],
                            'children' => [
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'full_name',
                                    'label'      => 'Full Name',
                                    'input-type' => 'text',
                                    'required'   => true,
                                ],
                                [
                                    'type'        => 'TextInput',
                                    'name'        => 'mobile_number',
                                    'label'       => 'Mobile Number',
                                    'input-type'  => 'phone',
                                    'min-chars'   => 10,
                                    'max-chars'   => 15,
                                    'helper-text' => 'Enter a valid 10-digit numeric mobile number',
                                    'required'    => true,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'email',
                                    'label'      => 'Email Address (Optional)',
                                    'input-type' => 'email',
                                    'required'   => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'preferred_location',
                                    'label'      => 'Preferred Location',
                                    'input-type' => 'text',
                                    'required'   => true,
                                    'enabled'    => false,
                                ],
                                [
                                    'type'       => 'TextInput',
                                    'name'       => 'selected_project',
                                    'label'      => 'Selected Project',
                                    'input-type' => 'text',
                                    'required'   => true,
                                    'enabled'    => false,
                                ],
                                [
                                    'type'        => 'Dropdown',
                                    'name'        => 'preferred_plot_size',
                                    'label'       => 'Preferred Plot Size (Optional)',
                                    'required'    => false,
                                    'data-source' => '${data.plot_size_options}',
                                ],
                                [
                                    'type'        => 'Dropdown',
                                    'name'        => 'budget',
                                    'label'       => 'Approximate Budget (Optional)',
                                    'required'    => false,
                                    'data-source' => '${data.budget_options}',
                                ],
                                [
                                    'type'        => 'RadioButtonsGroup',
                                    'name'        => 'purchase_purpose',
                                    'label'       => 'Purchase Purpose',
                                    'required'    => true,
                                    'data-source' => '${data.purpose_options}',
                                ],
                                [
                                    'type'            => 'Footer',
                                    'label'           => 'Submit Enquiry',
                                    'on-click-action' => [
                                        'name'    => 'data_exchange',
                                        'payload' => [
                                            'screen_action'       => 'submit_enquiry',
                                            'location_id'         => '${data.location_id}',
                                            'project_id'          => '${data.project_id}',
                                            'preferred_location'  => '${form.preferred_location}',
                                            'selected_project'    => '${form.selected_project}',
                                            'full_name'           => '${form.full_name}',
                                            'mobile_number'       => '${form.mobile_number}',
                                            'email'               => '${form.email}',
                                            'preferred_plot_size' => '${form.preferred_plot_size}',
                                            'budget'              => '${form.budget}',
                                            'purchase_purpose'    => '${form.purchase_purpose}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],

            // Screen 5 – Enquiry Confirmation (Terminal)
            [
                'id'       => 'ENQUIRY_CONFIRM',
                'title'    => 'Thank You!',
                'terminal' => true,
                'success'  => true,
                'data'     => [
                    'enquiry_ref'          => ['type' => 'string', '__example__' => 'DVM-2026-1001'],
                    'customer_name'        => ['type' => 'string', '__example__' => 'Aarav Patel'],
                    'mobile_number'        => ['type' => 'string', '__example__' => '9876543210'],
                    'email'                => ['type' => 'string', '__example__' => ''],
                    'selected_location'    => ['type' => 'string', '__example__' => 'Kovilpalayam'],
                    'location_id'          => ['type' => 'string', '__example__' => 'kovilpalayam'],
                    'selected_project'     => ['type' => 'string', '__example__' => 'Royal Dream City'],
                    'project_id'           => ['type' => 'string', '__example__' => 'royal-dream-city-kovilpalayam'],
                    'preferred_plot_size'  => ['type' => 'string', '__example__' => '1000 - 1350 sq.ft (2.5 - 3 Cents)'],
                    'budget'               => ['type' => 'string', '__example__' => '₹15 Lakhs - ₹25 Lakhs'],
                    'purchase_purpose'     => ['type' => 'string', '__example__' => 'Build a Home'],
                    'confirmation_summary' => ['type' => 'string', '__example__' => "Customer Name: Aarav Patel\nSelected Location: Kovilpalayam\nSelected Project: Royal Dream City\nEnquiry Reference: DVM-2026-1001"],
                ],
                'layout' => [
                    'type'     => 'SingleColumnLayout',
                    'children' => [
                        ['type' => 'TextHeading', 'text' => 'Thank You!'],
                        ['type' => 'TextBody', 'text' => "Thank you for your interest in Dream Villa Makers.\n\nYour property enquiry has been successfully submitted.\n\nOur team will contact you shortly."],
                        ['type' => 'TextBody', 'text' => '${data.confirmation_summary}'],
                        [
                            'type'            => 'Footer',
                            'label'           => 'Done',
                            'on-click-action' => [
                                'name'    => 'complete',
                                'payload' => [
                                    'enquiry_ref'         => '${data.enquiry_ref}',
                                    'customer_name'       => '${data.customer_name}',
                                    'mobile_number'       => '${data.mobile_number}',
                                    'email'               => '${data.email}',
                                    'selected_location'   => '${data.selected_location}',
                                    'location_id'         => '${data.location_id}',
                                    'selected_project'    => '${data.selected_project}',
                                    'project_id'          => '${data.project_id}',
                                    'preferred_plot_size' => '${data.preferred_plot_size}',
                                    'budget'              => '${data.budget}',
                                    'purchase_purpose'    => '${data.purchase_purpose}',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

/**
 * Validate customer enquiry submission input.
 * Returns normalized fields + validation error message (empty string when valid).
 *
 * @return array{ok:bool,error:string,data:array<string,string>}
 */
function sk_wa_dvm_validate_enquiry_input(array $input): array {
    $name = trim((string)($input['full_name'] ?? $input['customer_name'] ?? ''));
    $rawMobile = trim((string)($input['mobile_number'] ?? ''));
    $mobileDigits = preg_replace('/\D+/', '', $rawMobile) ?? '';
    $email = trim((string)($input['email'] ?? ''));

    if ($name === '' || strlen($name) < 2) {
        return ['ok' => false, 'error' => 'Full Name is required (at least 2 characters).', 'data' => []];
    }
    if ($rawMobile === '' || preg_match('/[A-Za-z]/', $rawMobile)) {
        return ['ok' => false, 'error' => 'Valid numeric Mobile Number is required (digits only, 10 to 15 digits).', 'data' => []];
    }
    if (!preg_match('/^\d{10,15}$/', $mobileDigits)) {
        return ['ok' => false, 'error' => 'Mobile Number must contain 10 to 15 numeric digits.', 'data' => []];
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid Email Address or leave it blank.', 'data' => []];
    }

    $locId = trim((string)($input['location_id'] ?? $input['preferred_location'] ?? ''));
    $loc = sk_wa_dvm_get_location($locId);
    $projId = trim((string)($input['project_id'] ?? $input['selected_project'] ?? ''));
    $proj = sk_wa_dvm_get_project($projId, $loc ? $loc['id'] : '');
    if (!$proj && $projId !== '') {
        // Fallback match by project name/id across catalog if location label was overridden
        $proj = sk_wa_dvm_get_project($projId);
    }
    if ($proj && !$loc) {
        $loc = sk_wa_dvm_get_location($proj['location_id']);
    }
    if (!$loc || !$proj) {
        return ['ok' => false, 'error' => 'Selected Location and Project must match a Dream Villa Makers property.', 'data' => []];
    }

    return [
        'ok'    => true,
        'error' => '',
        'data'  => [
            'customer_name'       => $name,
            'mobile_number'       => $mobileDigits,
            'email'               => $email,
            'location_id'         => $loc['id'],
            'selected_location'   => $loc['name'],
            'project_id'          => $proj['id'],
            'selected_project'    => $proj['name'],
            'preferred_plot_size' => trim((string)($input['preferred_plot_size'] ?? '')),
            'budget'              => trim((string)($input['budget'] ?? '')),
            'purchase_purpose'    => trim((string)($input['purchase_purpose'] ?? '')) ?: 'Investment',
        ],
    ];
}

/**
 * Resolve tenant/campaign/flow/template correlation context from a flow_token.
 *
 * @return array{tenant_id:int,campaign_id:int,template_id:int,flow_id:int,meta_flow_id:string,wa_phone:string}
 */
function sk_wa_dvm_resolve_correlation_context(string $flowToken, array $override = []): array {
    $tenantId = max(0, (int)($override['tenant_id'] ?? 0));
    $campaignId = max(0, (int)($override['campaign_id'] ?? 0));
    $templateId = max(0, (int)($override['template_id'] ?? 0));
    $flowId = max(0, (int)($override['flow_id'] ?? 0));
    $metaFlowId = trim((string)($override['meta_flow_id'] ?? ''));
    $waPhone = preg_replace('/\D+/', '', (string)($override['wa_phone'] ?? '')) ?? '';

    if ($flowToken !== '' && function_exists('sk_wa_flow_parse_correlation_token')) {
        $parsed = sk_wa_flow_parse_correlation_token($flowToken);
        if (empty($parsed['tampered'])) {
            if ($tenantId < 1 && !empty($parsed['tenant_id'])) {
                $tenantId = (int)$parsed['tenant_id'];
            }
            if ($campaignId < 1 && !empty($parsed['campaign_id'])) {
                $campaignId = (int)$parsed['campaign_id'];
            }
            if ($flowId < 1 && !empty($parsed['flow_id'])) {
                $flowId = (int)$parsed['flow_id'];
            }
            if ($waPhone === '' && !empty($parsed['phone'])) {
                $waPhone = (string)$parsed['phone'];
            }
        }
    }

    if (function_exists('get_instance') && ($CI =& get_instance()) && isset($CI->db)) {
        if ($flowToken !== '' && $CI->db->table_exists('flow_campaign_messages')) {
            $cm = $CI->db->where('flow_token', $flowToken)->order_by('id', 'DESC')->limit(1)->get('flow_campaign_messages')->row_array();
            if ($cm) {
                $tenantId = $tenantId > 0 ? $tenantId : (int)($cm['tenant_id'] ?? 0);
                $campaignId = $campaignId > 0 ? $campaignId : (int)($cm['campaign_id'] ?? 0);
                $flowId = $flowId > 0 ? $flowId : (int)($cm['flow_id'] ?? 0);
                $waPhone = $waPhone !== '' ? $waPhone : preg_replace('/\D+/', '', (string)($cm['customer_phone'] ?? '')) ?? '';
            }
        }
        if ($campaignId > 0 && $CI->db->table_exists('flow_campaigns')) {
            $camp = $CI->db->where('id', $campaignId)->get('flow_campaigns')->row_array();
            if ($camp) {
                $tenantId = $tenantId > 0 ? $tenantId : (int)($camp['tenant_id'] ?? 0);
                $flowId = $flowId > 0 ? $flowId : (int)($camp['flow_id'] ?? 0);
                $templateId = $templateId > 0 ? $templateId : (int)($camp['template_id'] ?? 0);
                $metaFlowId = $metaFlowId !== '' ? $metaFlowId : trim((string)($camp['meta_flow_id'] ?? ''));
            }
        }
        if ($flowId < 1 && $CI->db->table_exists('wa_flows')) {
            $q = $CI->db->like('endpoint_uri', 'whatsapp/flow/dvm');
            if ($tenantId > 0) {
                $q->where('vendor_id', $tenantId);
            }
            $fRow = $q->order_by('id', 'DESC')->limit(1)->get('wa_flows')->row_array();
            if ($fRow) {
                $flowId = (int)$fRow['id'];
                $tenantId = $tenantId > 0 ? $tenantId : (int)($fRow['vendor_id'] ?? 0);
                $metaFlowId = $metaFlowId !== '' ? $metaFlowId : trim((string)($fRow['meta_flow_id'] ?? ''));
                $templateId = $templateId > 0 ? $templateId : (int)($fRow['reengagement_template_id'] ?? 0);
            }
        } elseif ($flowId > 0 && ($metaFlowId === '' || $templateId < 1) && $CI->db->table_exists('wa_flows')) {
            $fRow = $CI->db->where('id', $flowId)->get('wa_flows')->row_array();
            if ($fRow) {
                $metaFlowId = $metaFlowId !== '' ? $metaFlowId : trim((string)($fRow['meta_flow_id'] ?? ''));
                $templateId = $templateId > 0 ? $templateId : (int)($fRow['reengagement_template_id'] ?? 0);
                $tenantId = $tenantId > 0 ? $tenantId : (int)($fRow['vendor_id'] ?? 0);
            }
        }
    }

    return [
        'tenant_id'    => $tenantId,
        'campaign_id'  => $campaignId,
        'template_id'  => $templateId,
        'flow_id'      => $flowId,
        'meta_flow_id' => $metaFlowId,
        'wa_phone'     => $waPhone,
    ];
}

/**
 * Generate unique Enquiry Reference ID (e.g., DVM-2026-4821).
 */
function sk_wa_dvm_generate_enquiry_ref(): string {
    return 'DVM-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/**
 * Persist a Dream Villa Makers property enquiry cleanly in dvm_property_enquiries.
 *
 * @return array{ok:bool,id:int,enquiry_ref:string,error?:string}
 */
function sk_wa_dvm_record_enquiry(array $cleanData, array $context = []): array {
    $CI =& get_instance();
    if (!$CI || !isset($CI->db)) {
        return ['ok' => false, 'id' => 0, 'enquiry_ref' => '', 'error' => 'Database unavailable.'];
    }
    sk_wa_dvm_ensure_schema();
    $now = date('Y-m-d H:i:s');
    $ref = trim((string)($context['enquiry_ref'] ?? ''));
    if ($ref === '') {
        $ref = sk_wa_dvm_generate_enquiry_ref();
    }
    $existing = $CI->db->where('enquiry_ref', $ref)->get('dvm_property_enquiries')->row_array();
    $tenantId = max(0, (int)($context['tenant_id'] ?? 0));
    $submittedAt = trim((string)($context['submitted_at'] ?? '')) ?: $now;

    $record = [
        'enquiry_ref'         => $ref,
        'tenant_id'           => $tenantId,
        'campaign_id'         => !empty($context['campaign_id']) ? (int)$context['campaign_id'] : null,
        'template_id'         => !empty($context['template_id']) ? (int)$context['template_id'] : null,
        'flow_id'             => !empty($context['flow_id']) ? (int)$context['flow_id'] : null,
        'meta_flow_id'        => !empty($context['meta_flow_id']) ? (string)$context['meta_flow_id'] : null,
        'wamid'               => !empty($context['wamid']) ? (string)$context['wamid'] : null,
        'flow_submission_id'  => !empty($context['flow_submission_id']) ? (int)$context['flow_submission_id'] : null,
        'wa_phone'            => preg_replace('/\D+/', '', (string)($context['wa_phone'] ?? $cleanData['mobile_number'] ?? '')) ?? '',
        'customer_name'       => (string)($cleanData['customer_name'] ?? ''),
        'mobile_number'       => (string)($cleanData['mobile_number'] ?? ''),
        'email'               => (string)($cleanData['email'] ?? ''),
        'selected_location'   => (string)($cleanData['selected_location'] ?? ''),
        'location_slug'       => (string)($cleanData['location_id'] ?? ''),
        'selected_project'    => (string)($cleanData['selected_project'] ?? ''),
        'project_slug'        => (string)($cleanData['project_id'] ?? ''),
        'preferred_plot_size' => (string)($cleanData['preferred_plot_size'] ?? ''),
        'budget'              => (string)($cleanData['budget'] ?? ''),
        'purchase_purpose'    => (string)($cleanData['purchase_purpose'] ?? ''),
        'enquiry_status'      => strtoupper(trim((string)($context['enquiry_status'] ?? 'NEW'))) ?: 'NEW',
        'source_channel'      => trim((string)($context['source_channel'] ?? 'whatsapp_flow')) ?: 'whatsapp_flow',
        'raw_payload_json'    => isset($context['raw_payload_json']) ? (string)$context['raw_payload_json'] : json_encode($cleanData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'submitted_at'        => $submittedAt,
        'updated_at'          => $now,
    ];

    if ($existing) {
        // Reconcile missing webhook correlation metadata without clobbering status or creating duplicates.
        $upd = ['updated_at' => $now];
        foreach (['campaign_id', 'template_id', 'flow_id', 'meta_flow_id', 'wamid', 'flow_submission_id'] as $col) {
            if (empty($existing[$col]) && !empty($record[$col])) {
                $upd[$col] = $record[$col];
            }
        }
        if (!empty($context['wa_phone'])) {
            $upd['wa_phone'] = $record['wa_phone'];
        }
        if ($existing['tenant_id'] == 0 && $tenantId > 0) {
            $upd['tenant_id'] = $tenantId;
        }
        $CI->db->where('id', (int)$existing['id'])->update('dvm_property_enquiries', $upd);
        return ['ok' => true, 'id' => (int)$existing['id'], 'enquiry_ref' => $ref];
    }

    $record['created_at'] = $now;
    $CI->db->insert('dvm_property_enquiries', $record);
    return ['ok' => true, 'id' => (int)$CI->db->insert_id(), 'enquiry_ref' => $ref];
}

/**
 * Sync an enquiry from WhatsApp webhook nfm_reply completion so campaign, flow, template, wamid, and wa_phone match cleanly.
 *
 * @return array{ok:bool,id:int,enquiry_ref:string}|null
 */
function sk_wa_dvm_sync_enquiry_from_webhook(array $payload, array $webhookMeta): ?array {
    if (empty($payload['enquiry_ref']) && empty($payload['selected_project']) && empty($payload['project_id'])) {
        return null;
    }
    $val = sk_wa_dvm_validate_enquiry_input($payload);
    if (empty($val['ok'])) {
        return null;
    }
    $ref = trim((string)($payload['enquiry_ref'] ?? ''));
    return sk_wa_dvm_record_enquiry($val['data'], [
        'enquiry_ref'        => $ref,
        'tenant_id'          => (int)($webhookMeta['tenant_id'] ?? 0),
        'campaign_id'        => (int)($webhookMeta['campaign_id'] ?? 0),
        'template_id'        => (int)($webhookMeta['template_id'] ?? 0),
        'flow_id'            => (int)($webhookMeta['flow_id'] ?? 0),
        'meta_flow_id'       => (string)($webhookMeta['meta_flow_id'] ?? ''),
        'wamid'              => (string)($webhookMeta['inbound_wamid'] ?? ''),
        'flow_submission_id' => (int)($webhookMeta['submission_id'] ?? 0),
        'wa_phone'           => (string)($webhookMeta['peer'] ?? ''),
        'submitted_at'       => (string)($webhookMeta['submitted_at'] ?? date('Y-m-d H:i:s')),
        'raw_payload_json'   => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

/**
 * Runtime Flow Data Exchange handler for Dream Villa Makers 5-screen WhatsApp Flow.
 * Handles PING, INIT, BACK, and DATA_EXCHANGE cleanly with strict location-to-project mapping.
 *
 * @param array<string,mixed> $data Decrypted Meta request payload.
 * @param bool $persist Whether to persist submitted enquiries in DB (false allowed in unit tests without DB).
 * @return array<string,mixed>
 */
function sk_wa_dvm_flow_handle(array $data, bool $persist = true): array {
    $ver = trim((string)($data['version'] ?? '3.0')) ?: '3.0';
    $action = strtoupper(trim((string)($data['action'] ?? '')));
    $screen = trim((string)($data['screen'] ?? ''));
    $token = trim((string)($data['flow_token'] ?? ''));
    $inner = is_array($data['data'] ?? null) ? $data['data'] : [];

    // 1. Health check ping required by Meta before publishing an endpoint Flow
    if ($action === 'PING') {
        return ['version' => $ver, 'data' => ['status' => 'active']];
    }

    // Helper closures to construct clean screen payloads
    $makeLocationScreen = static function (string $error = '') use ($ver): array {
        return [
            'version' => $ver,
            'screen'  => 'LOCATION_SELECT',
            'data'    => [
                'has_error'     => $error !== '',
                'error_message' => $error !== '' ? $error : 'Please choose a location.',
                'locations'     => sk_wa_dvm_location_options(),
            ],
        ];
    };

    $makeProjectListScreen = static function (string $locId, string $error = '') use ($ver, $makeLocationScreen): array {
        $loc = sk_wa_dvm_get_location($locId);
        if (!$loc) {
            return $makeLocationScreen('Please select a valid Coimbatore location.');
        }
        $projs = sk_wa_dvm_project_options($loc['id']);
        $unit = count($projs) === 1 ? 'property' : 'properties';
        return [
            'version' => $ver,
            'screen'  => 'PROJECT_LIST',
            'data'    => [
                'has_error'         => $error !== '',
                'error_message'     => $error !== '' ? $error : 'Please choose a project.',
                'location_id'       => $loc['id'],
                'location_heading'  => 'Projects in ' . $loc['name'],
                'location_subtitle' => 'Showing ' . count($projs) . ' ' . $unit . ' in ' . $loc['name'] . ', Coimbatore. Select one to view details.',
                'projects'          => $projs,
            ],
        ];
    };

    $makeProjectDetailsScreen = static function (string $projectId, string $locId = '') use ($ver, $makeProjectListScreen, $makeLocationScreen): array {
        $proj = sk_wa_dvm_get_project($projectId, $locId);
        if (!$proj) {
            return $locId !== ''
                ? $makeProjectListScreen($locId, 'That project does not belong to the selected location. Choose from the list below.')
                : $makeLocationScreen('Please choose a valid location and project.');
        }
        return [
            'version' => $ver,
            'screen'  => 'PROJECT_DETAILS',
            'data'    => sk_wa_dvm_format_project_details_data($proj, true),
        ];
    };

    $makeEnquiryFormScreen = static function (string $projectId, string $locId = '', array $prev = [], string $error = '') use ($ver, $makeLocationScreen): array {
        $proj = sk_wa_dvm_get_project($projectId, $locId);
        $loc = $locId !== '' ? sk_wa_dvm_get_location($locId) : null;
        if (!$proj || !$loc) {
            return $makeLocationScreen('Please select a location and project before enquiring.');
        }
        $selects = sk_wa_dvm_enquiry_select_options();
        return [
            'version' => $ver,
            'screen'  => 'ENQUIRY_FORM',
            'data'    => [
                'has_error'          => $error !== '',
                'error_message'      => $error !== '' ? $error : 'Please check the required enquiry fields.',
                'location_id'        => $loc['id'],
                'project_id'         => $proj['id'],
                'preferred_location' => $loc['name'],
                'selected_project'   => $proj['name'],
                'init_full_name'     => trim((string)($prev['full_name'] ?? '')),
                'init_mobile_number' => trim((string)($prev['mobile_number'] ?? '')),
                'init_email'         => trim((string)($prev['email'] ?? '')),
                'plot_size_options'  => $selects['plot_size_options'],
                'budget_options'     => $selects['budget_options'],
                'purpose_options'    => $selects['purpose_options'],
            ],
        ];
    };

    // 2. Flow open (INIT)
    if ($action === 'INIT') {
        if ($screen === 'PROJECT_LIST' && !empty($inner['location_id'])) {
            return $makeProjectListScreen((string)$inner['location_id']);
        }
        return $makeLocationScreen();
    }

    // 3. Back button refresh (when refresh_on_back: true)
    if ($action === 'BACK') {
        if ($screen === 'PROJECT_LIST') {
            $locId = trim((string)($inner['location_id'] ?? ''));
            return $locId !== '' ? $makeProjectListScreen($locId) : $makeLocationScreen();
        }
        if ($screen === 'PROJECT_DETAILS') {
            return $makeProjectDetailsScreen((string)($inner['project_id'] ?? ''), (string)($inner['location_id'] ?? ''));
        }
        return $makeLocationScreen();
    }

    // 4. Screen transitions & form submission (DATA_EXCHANGE)
    $screenAction = strtolower(trim((string)($inner['screen_action'] ?? '')));

    if ($screenAction === 'back_to_locations') {
        return $makeLocationScreen();
    }
    if ($screenAction === 'back_to_projects') {
        return $makeProjectListScreen((string)($inner['location_id'] ?? ''));
    }

    if ($screen === 'LOCATION_SELECT' || $screenAction === 'select_location') {
        $locId = trim((string)($inner['location_id'] ?? ''));
        if ($locId === '' || !sk_wa_dvm_get_location($locId)) {
            return $makeLocationScreen('Please choose a Coimbatore location to view available projects.');
        }
        return $makeProjectListScreen($locId);
    }

    if ($screen === 'PROJECT_LIST' || $screenAction === 'select_project') {
        $locId = trim((string)($inner['location_id'] ?? ''));
        $projId = trim((string)($inner['project_id'] ?? ''));
        return $makeProjectDetailsScreen($projId, $locId);
    }

    if ($screen === 'PROJECT_DETAILS' || $screenAction === 'open_enquiry') {
        return $makeEnquiryFormScreen((string)($inner['project_id'] ?? ''), (string)($inner['location_id'] ?? ''));
    }

    if ($screen === 'ENQUIRY_FORM' || $screenAction === 'submit_enquiry') {
        $validated = sk_wa_dvm_validate_enquiry_input($inner);
        if (empty($validated['ok'])) {
            return $makeEnquiryFormScreen(
                (string)($inner['project_id'] ?? ''),
                (string)($inner['location_id'] ?? ''),
                $inner,
                (string)$validated['error']
            );
        }
        $clean = $validated['data'];
        $ref = sk_wa_dvm_generate_enquiry_ref();
        if ($persist && function_exists('get_instance') && ($CI =& get_instance()) && isset($CI->db)) {
            $ctx = sk_wa_dvm_resolve_correlation_context($token);
            $ctx['enquiry_ref'] = $ref;
            $ctx['raw_payload_json'] = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            sk_wa_dvm_record_enquiry($clean, $ctx);
        }

        $summary = "Customer Name: {$clean['customer_name']}\n"
            . "Selected Location: {$clean['selected_location']}\n"
            . "Selected Project: {$clean['selected_project']}\n"
            . "Enquiry Ref No: {$ref}";

        return [
            'version' => $ver,
            'screen'  => 'ENQUIRY_CONFIRM',
            'data'    => [
                'enquiry_ref'          => $ref,
                'customer_name'        => $clean['customer_name'],
                'mobile_number'        => $clean['mobile_number'],
                'email'                => $clean['email'],
                'selected_location'    => $clean['selected_location'],
                'location_id'          => $clean['location_id'],
                'selected_project'     => $clean['selected_project'],
                'project_id'           => $clean['project_id'],
                'preferred_plot_size'  => $clean['preferred_plot_size'],
                'budget'               => $clean['budget'],
                'purchase_purpose'     => $clean['purchase_purpose'],
                'confirmation_summary' => $summary,
            ],
        ];
    }

    // Safe fallback returns Location Selection
    return $makeLocationScreen();
}

/**
 * Valid workflow statuses for Dream Villa Makers property enquiries.
 *
 * @return list<string>
 */
function sk_wa_dvm_enquiry_statuses(): array {
    return ['NEW', 'CONTACTED', 'SITE_VISIT_SCHEDULED', 'QUALIFIED', 'CONVERTED', 'CLOSED'];
}

/**
 * Ensure the Dream Villa Makers 5-screen Flow Studio row (and optionally Meta publish + Flow template).
 *
 * @return array{ok:bool,flow_id:int,meta_flow_id:string,template_id:int,template_name:string,banner_url:string,text:string}
 */
function sk_wa_dvm_flow_ensure(int $vendorId, bool $publishMeta = false, bool $createTemplate = true): array {
    if ($vendorId < 1) {
        return [
            'ok' => false, 'flow_id' => 0, 'meta_flow_id' => '',
            'template_id' => 0, 'template_name' => '', 'banner_url' => '',
            'text' => 'Vendor context required.',
        ];
    }

    $CI =& get_instance();
    $CI->load->helper(['sk_whatsapp_cloud', 'sk_wa_flow_studio']);
    $CI->load->model(['Sk_Wa_Flow_studio_model', 'Sk_Admin_model']);
    sk_wa_flow_studio_ensure_schema();
    sk_wa_dvm_ensure_schema();

    $brand = sk_wa_dvm_brand_info();
    $slug = (string)$brand['template_name'];
    $banner = sk_wa_dvm_ensure_local_banner();
    $bannerUrl = !empty($banner['ok']) ? (string)($banner['url'] ?? '') : '';

    $builder = sk_wa_dvm_flow_builder();
    if ($bannerUrl !== '') {
        $builder['send_message']['header_type'] = 'image';
        $builder['send_message']['header_media_url'] = $bannerUrl;
    }

    $gen = sk_wa_flow_studio_generate_json($builder);
    if (empty($gen['ok'])) {
        return [
            'ok' => false, 'flow_id' => 0, 'meta_flow_id' => '',
            'template_id' => 0, 'template_name' => '', 'banner_url' => $bannerUrl,
            'text' => 'DVM Flow JSON generation failed: ' . implode(' ', (array)($gen['errors'] ?? [])),
        ];
    }

    $existing = $CI->db->where('vendor_id', $vendorId)->where('slug', $slug)->get('wa_flows')->row_array();
    $payload = [
        'vendor_id'         => $vendorId,
        'name'              => (string)$brand['flow_name'],
        'slug'              => $slug,
        'categories'        => 'LEAD_GENERATION',
        'flow_json_version' => '7.0',
        'data_api_version'  => '3.0',
        'endpoint_uri'      => sk_wa_dvm_flow_endpoint_url(),
        'builder_json'      => json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'generated_json'    => json_encode($gen['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'notes'             => 'Dream Villa Makers 5-screen Coimbatore property discovery & enquiry Flow (Data Exchange v3.0).',
    ];

    if ($existing) {
        $flowId = (int)$existing['id'];
        $CI->Sk_Wa_Flow_studio_model->save($payload, $flowId);
    } else {
        $payload['meta_status'] = 'DRAFT';
        $payload['publish_status'] = 'draft';
        $flowId = $CI->Sk_Wa_Flow_studio_model->save($payload, 0);
    }

    $row = $CI->Sk_Wa_Flow_studio_model->get($flowId, $vendorId);
    $metaId = trim((string)($row['meta_flow_id'] ?? ''));
    $templateId = (int)($row['reengagement_template_id'] ?? 0);
    $templateName = '';
    $text = $existing ? 'Dream Villa Makers Flow updated locally.' : 'Dream Villa Makers Flow created locally.';

    if (!$publishMeta) {
        return [
            'ok' => true, 'flow_id' => $flowId, 'meta_flow_id' => $metaId,
            'template_id' => $templateId, 'template_name' => $templateName,
            'banner_url' => $bannerUrl, 'text' => $text,
        ];
    }

    $settings = $CI->Sk_Admin_model->get_settings();
    $settings['vendor_id'] = $vendorId;
    if (!sk_wa_cloud_is_ready($settings, $vendorId)) {
        return [
            'ok' => false, 'flow_id' => $flowId, 'meta_flow_id' => $metaId,
            'template_id' => $templateId, 'template_name' => '', 'banner_url' => $bannerUrl,
            'text' => $text . ' ' . sk_wa_cloud_not_ready_reason($settings, $vendorId),
        ];
    }

    if ($metaId === '') {
        $created = sk_wa_flow_studio_meta_create($row, $settings, $vendorId);
        if (empty($created['ok'])) {
            return [
                'ok' => false, 'flow_id' => $flowId, 'meta_flow_id' => '',
                'template_id' => $templateId, 'template_name' => '', 'banner_url' => $bannerUrl,
                'text' => (string)($created['text'] ?? 'Meta Flow creation failed.'),
            ];
        }
        $metaId = (string)($created['data']['id'] ?? '');
        $CI->Sk_Wa_Flow_studio_model->save([
            'meta_flow_id' => $metaId !== '' ? $metaId : null,
            'meta_status'  => 'DRAFT',
        ], $flowId);
        $row = $CI->Sk_Wa_Flow_studio_model->get($flowId, $vendorId) ?: $row;
    } else {
        // Sync updated Flow JSON/endpoint to existing Meta draft if still mutable.
        sk_wa_flow_studio_meta_update_json($metaId, $row, $settings, $vendorId);
    }

    if ($metaId !== '') {
        $pub = sk_wa_flow_studio_meta_publish($metaId, $settings, $vendorId);
        if (!empty($pub['ok'])) {
            $CI->Sk_Wa_Flow_studio_model->save([
                'meta_status'    => 'PUBLISHED',
                'publish_status' => 'published',
            ], $flowId);
            $text .= ' Published to Meta.';
        } else {
            return [
                'ok' => false, 'flow_id' => $flowId, 'meta_flow_id' => $metaId,
                'template_id' => $templateId, 'template_name' => '', 'banner_url' => $bannerUrl,
                'text' => $text . ' Meta publish: ' . (string)($pub['text'] ?? 'failed'),
            ];
        }

        if ($createTemplate) {
            $row = $CI->Sk_Wa_Flow_studio_model->get($flowId, $vendorId) ?: $row;
            $tplRes = sk_wa_cloud_create_template_from_flow($vendorId, $row, 'MARKETING');
            if (!empty($tplRes['template_id'])) {
                $templateId = (int)$tplRes['template_id'];
                $templateName = (string)($tplRes['template_name'] ?? '');
                $CI->Sk_Wa_Flow_studio_model->save(['reengagement_template_id' => $templateId], $flowId);
                $text .= ' Flow template "' . $templateName . '" synced (' . (string)($tplRes['status'] ?? 'PENDING') . ').';
            }
        }
    }

    if (function_exists('sk_wa_flow_studio_log')) {
        sk_wa_flow_studio_log($vendorId, $flowId, 'dvm_flow_ensure', [
            'meta_flow_id' => $metaId,
            'template_id'  => $templateId,
        ]);
    }

    return [
        'ok'            => true,
        'flow_id'       => $flowId,
        'meta_flow_id'  => $metaId,
        'template_id'   => $templateId,
        'template_name' => $templateName,
        'banner_url'    => $bannerUrl,
        'text'          => $text,
    ];
}

/**
 * Query Dream Villa Makers property enquiries with tenant boundary and filters.
 *
 * @return array{rows:list<array>,total:int,page:int,per_page:int,total_pages:int,status_counts:array<string,int>}
 */
function sk_wa_dvm_list_enquiries(int $scopeVid, array $filters = [], int $page = 1, int $perPage = 25): array {
    $CI =& get_instance();
    if (!$CI || !isset($CI->db)) {
        return ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'total_pages' => 1, 'status_counts' => []];
    }
    sk_wa_dvm_ensure_schema();
    $page = max(1, $page);
    $perPage = max(1, min(5000, $perPage));

    $applyScopeAndFilters = static function ($qb, bool $includeStatus = true) use ($scopeVid, $filters): void {
        if ($scopeVid > 0) {
            $qb->where('e.tenant_id', $scopeVid);
        } elseif (!empty($filters['tenant_id'])) {
            $qb->where('e.tenant_id', (int)$filters['tenant_id']);
        }
        if (!empty($filters['location_id'])) {
            $qb->where('e.location_slug', trim((string)$filters['location_id']));
        }
        if ($includeStatus && !empty($filters['enquiry_status'])) {
            $qb->where('e.enquiry_status', strtoupper(trim((string)$filters['enquiry_status'])));
        }
        if (!empty($filters['date_from'])) {
            $qb->where('e.submitted_at >=', trim((string)$filters['date_from']) . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $qb->where('e.submitted_at <=', trim((string)$filters['date_to']) . ' 23:59:59');
        }
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $qb->group_start()
                ->like('e.enquiry_ref', $search)
                ->or_like('e.customer_name', $search)
                ->or_like('e.mobile_number', $search)
                ->or_like('e.wa_phone', $search)
                ->or_like('e.email', $search)
                ->or_like('e.selected_project', $search)
                ->or_like('e.selected_location', $search)
                ->group_end();
        }
    };

    $countQb = $CI->db->from('dvm_property_enquiries e');
    $applyScopeAndFilters($countQb, true);
    $total = (int)$countQb->count_all_results();
    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $hasVendors = $CI->db->table_exists('vendors');
    $hasCampaigns = $CI->db->table_exists('flow_campaigns');
    $hasFlows = $CI->db->table_exists('wa_flows');
    $selectCols = ['e.*'];
    if ($hasVendors) {
        $selectCols[] = "COALESCE(NULLIF(v.business_name, ''), NULLIF(v.owner_name, ''), CONCAT('Tenant #', e.tenant_id)) AS tenant_name";
    }
    if ($hasCampaigns) {
        $selectCols[] = 'fc.name AS campaign_name';
    }
    if ($hasFlows) {
        $selectCols[] = 'f.name AS flow_name';
    }
    $dataQb = $CI->db->select(implode(', ', $selectCols), false)
        ->from('dvm_property_enquiries e');
    if ($hasVendors) {
        $dataQb->join('vendors v', 'v.id = e.tenant_id', 'left');
    }
    if ($hasCampaigns) {
        $dataQb->join('flow_campaigns fc', 'fc.id = e.campaign_id', 'left');
    }
    if ($hasFlows) {
        $dataQb->join('wa_flows f', 'f.id = e.flow_id', 'left');
    }
    $applyScopeAndFilters($dataQb, true);
    $rows = $dataQb->order_by('e.submitted_at', 'DESC')->order_by('e.id', 'DESC')->limit($perPage, $offset)->get()->result_array();

    $statusQb = $CI->db->select('e.enquiry_status, COUNT(*) AS cnt')->from('dvm_property_enquiries e');
    $applyScopeAndFilters($statusQb, false);
    $statusRows = $statusQb->group_by('e.enquiry_status')->get()->result_array();
    $statusCounts = [];
    foreach ($statusRows as $sr) {
        $st = strtoupper(trim((string)($sr['enquiry_status'] ?? '')));
        if ($st !== '') {
            $statusCounts[$st] = (int)$sr['cnt'];
        }
    }

    return [
        'rows'          => $rows,
        'total'         => $total,
        'page'          => $page,
        'per_page'      => $perPage,
        'total_pages'   => $totalPages,
        'status_counts' => $statusCounts,
    ];
}

/**
 * Update status of a DVM property enquiry within tenant scope.
 *
 * @return array{ok:bool,status?:string,error?:string}
 */
function sk_wa_dvm_update_enquiry_status(int $id, string $status, int $scopeVid = 0): array {
    $CI =& get_instance();
    if (!$CI || !isset($CI->db) || $id < 1) {
        return ['ok' => false, 'error' => 'Invalid enquiry ID.'];
    }
    sk_wa_dvm_ensure_schema();
    $status = strtoupper(trim($status));
    if (!in_array($status, sk_wa_dvm_enquiry_statuses(), true)) {
        return ['ok' => false, 'error' => 'Invalid enquiry status.'];
    }
    $q = $CI->db->where('id', $id);
    if ($scopeVid > 0) {
        $q->where('tenant_id', $scopeVid);
    }
    $row = $q->get('dvm_property_enquiries')->row_array();
    if (!$row) {
        return ['ok' => false, 'error' => 'Property enquiry not found.'];
    }
    $CI->db->where('id', $id)->update('dvm_property_enquiries', [
        'enquiry_status' => $status,
        'updated_at'     => date('Y-m-d H:i:s'),
    ]);
    return ['ok' => true, 'status' => $status];
}
