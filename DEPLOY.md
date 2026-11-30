# Push → live deploy (TalkAI Pilot)

## Flow

1. You push to `main` on GitHub  
2. GitHub Actions checks out the repo on the runner  
3. **rsync** copies code to Hostinger `public_html` (excludes `.env`, `database.php`, uploads, `assets/images`)  
4. Live site updates: https://talkaipilot.com  

Private repos cannot `git pull` on Hostinger without a deploy token; rsync avoids that.

## What deploy never overwrites (server wins)

| Path | Why |
|------|-----|
| `application/config/database.php` | Live DB credentials |
| `application/config/deploy_webhook_secret.php` | Deploy token |
| `.env` | Live secrets |
| `assets/uploads/` | Product / user uploaded images |
| `uploads/` | Other uploads |
| `assets/images/` | Server-maintained images |

Local product images and DB dumps are gitignored (`assets/uploads/**`, `/scratch/`, `shopkart*.sql`). Do **not** commit upload folders — keep media only on Hostinger.

## Hostinger SSH (current)

| Field | Value |
|--------|--------|
| Host | `185.224.137.104` |
| Port | `65002` |
| User | `u221026474` |
| App path | `/home/u221026474/domains/talkaipilot.com/public_html` |

## SSH key pair (local)

Generated on your PC (not in the repo):

| File | Path |
|------|------|
| Private | `%USERPROFILE%\.ssh\hostinger_talkaipilot` |
| Public | `%USERPROFILE%\.ssh\hostinger_talkaipilot.pub` |

### 1) Add **public** key on Hostinger

1. Open [hPanel → SSH Access](https://hpanel.hostinger.com/) for talkaipilot.com  
2. Enable SSH if needed  
3. Paste the **entire** public key line into Authorized keys / SSH keys  
4. Save

Public key starts with `ssh-ed25519 ...`

### 2) Add **private** key to GitHub

1. Open https://github.com/VELRK/mcp/settings/secrets/actions  
2. New repository secret → name: `HOSTINGER_SSH_KEY`  
3. Value = **full private key** from `%USERPROFILE%\.ssh\hostinger_talkaipilot`  
   (include `-----BEGIN ... KEY-----` through `-----END ... KEY-----`)  
4. Save

Never commit the private key. Never put it in the repo or chat.

### 3) Test login (optional)

```powershell
ssh -i $env:USERPROFILE\.ssh\hostinger_talkaipilot -p 65002 u221026474@185.224.137.104
```

> Old VPS secrets (`VPS_HOST`, `VPS_USER`, `VPS_SSH_KEY`) are unused by this workflow now; remove them later when Hostinger is confirmed.

## One-time server prep

On Hostinger SSH once:

```bash
cd /home/u221026474/domains/talkaipilot.com/public_html
# If not already a git clone of VELRK/mcp:
# git init && git remote add origin https://github.com/VELRK/mcp.git
git fetch origin main
git checkout -B main origin/main
```

Ensure `application/config/database.php` and `.env` exist on the server before first hard reset deploy.
