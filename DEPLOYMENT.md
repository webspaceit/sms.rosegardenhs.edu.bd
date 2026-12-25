# Project deployment

Run `push-project.bat` from the project folder. Choose shared hosting, VPS, or both. You can also run `push-project.bat -Target shared`, `-Target vps`, or `-Target both`.

The script first checks SSH login, Git, and the project folder on every selected server. If a check fails, it stops before committing or pushing. Then it shows Git changes, asks for confirmation and a commit message, commits, pushes to `origin`, and deploys each selected server.

Deployment settings live in `deploy.local.json`, which is excluded from Git. Copy `deploy.example.json` if the local file does not exist. Each target needs:

- SSH user, host and port
- SSH key file (`keyFile`, optional; the default SSH identity is used when empty)
- Absolute project folder on the server

Both targets must already have a Git checkout of the chosen branch with `origin` configured and GitHub access. On each server the script fetches `origin/<branch>` and runs `git checkout -f -B <branch> origin/<branch>`. This updates tracked files and keeps ignored local files, such as `.env`, `config/database.php`, logs, sessions and uploads. If the server checkout is on a different branch (for example `master`), the script creates and switches to the configured branch. No database migrations or environment-file uploads are performed by this script.

Git commands use `-c safe.directory=<path>`, so they work when the SSH user is not the folder owner. When the SSH user is `root` and the folder belongs to another user (for example `www-data`), the script runs Git as that owner with `runuser`, so new files keep the owner of the folder.

`cpanel.bkabd.com` and `sms.rosegardenhs.edu.bd` point to the same VPS. The VPS entry uses the same `root` account and `id_ed25519_cpanel` key as the cpanel project deployment.

## If SSH login fails

The script stops before commit and push when a server cannot be reached.

- `Connection timed out`: the server does not answer on the SSH port. HTTPS can still work. The UFW firewall or fail2ban on the server may block the IP of this PC. Log in to the panel, open Security > Fail2ban and click unban for your IP, then open Security > Firewall, delete a deny rule for your IP, or add an allow rule for the IP. The Security > SSH page shows the real SSH port. The Security pages in the panel run as the web user, so they cannot read the real UFW and fail2ban state. To check it, run `sudo -n /usr/local/bin/cpanel-helper firewall status` and `sudo -n /usr/local/bin/cpanel-helper fail2ban jail sshd` in the panel Web Terminal (Server Utilities > Terminal).
- `Permission denied (publickey)`: the SSH user or key is wrong.
- `The ... project folder does not exist`: the folder path is wrong.
- `The ... project folder is not writable`: the SSH user cannot write the folder.

Shared hosting SSH blocks port forwarding, and it does not have the VPS key. You cannot deploy to the VPS through the shared host.
