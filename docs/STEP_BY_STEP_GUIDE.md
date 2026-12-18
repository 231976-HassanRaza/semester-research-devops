# Step-by-step guide (about 2–3 hours of your time)

Everything is already written. You only need to: put it on GitHub, run it, take screenshots, deploy on EC2, run Ansible, compile the paper, submit.

## Step 0 — Fill placeholders (10 min)
Search the whole folder for `<` and `FILL`:
- `README.md`: your name, GitHub URL, EC2 IP, baseline paper, journal.
- `paper/refs.bib`: the `baseline` entry (your semester baseline paper).
- `paper/main.tex`: author name, university, email. `paper/body.tex`: the red `\fillin{...}` AWS numbers (after Step 5).

## Step 1 — GitHub repo with branches (10 min)
```bash
cd semester-research-devops
git init -b main
git add . && git commit -m "Initial capstone project"
git remote add origin https://github.com/<you>/semester-research-devops.git
git push -u origin main
git checkout -b develop && git push -u origin develop
git checkout -b feature/devops-docs && git push -u origin feature/devops-docs
git checkout main
```
(Create the empty repo on github.com first. Add a few more small commits on `develop`/`feature/*` and merge them with a PR to show clean branching.)

## Step 2 — Generate composer.lock (5 min, needs PHP 8.3 + Composer locally, or do it on the EC2 box)
```bash
cd backend-php && composer install && git add composer.lock && git commit -m "Add composer.lock" && git push
```
If you have no PHP locally, skip it — CI works without a lock file.

## Step 3 — Run the full stack with one command, take screenshots (15 min)
```bash
cp .env.example .env      # set APP_SECRET to any long random text; FRONTEND_PORT=4200 if port 80 is busy
docker compose up -d --build
docker compose ps         # SCREENSHOT 1 (3 services Up/healthy)
```
Open http://localhost (or :4200): Register → Log in → *Load sample* → *Run prediction*. **SCREENSHOT 2** (UI with PHP catalog table + prediction result).
Optional: `bash scripts/e2e.sh` (needs curl + jq). Then `bash scripts/tag-images.sh` and screenshot `docker images` (v1.0.0 + latest).

## Step 4 — Green GitHub Actions (15 min)
After the push, open the **Actions** tab.
- `Integration E2E` runs on every push → must be green.
- `Backend CI` / `Frontend CI` run only when files in `backend-php/` / `frontend/` change. To trigger each: Actions → select the workflow → **Run workflow**, or make a tiny change (e.g. add a comment) in that folder and push to `main`/`develop`.
- Screenshot each green run (3 screenshots) → save in `docs/screenshots/`.
- Failure isolation demo (optional bonus): break a PHPUnit test on a feature branch → only Backend CI goes red.
- If any job fails, open the log and fix (or paste it to me).

## Step 5 — AWS EC2 (30 min)
1. AWS Console → EC2 → Launch instance: Ubuntu 24.04, `t3.small` (t2.micro is too small for building images), 20 GB disk, create/download a key pair (`.pem`).
2. Security group inbound rules ONLY: SSH 22 (source *My IP*), HTTP 80 (0.0.0.0/0), Custom TCP 8080 (0.0.0.0/0). **SCREENSHOT: Security Group rules + instance details.**
3. Connect and install Docker:
```bash
chmod 400 key.pem && ssh -i key.pem ubuntu@<EC2-PUBLIC-IP>
sudo apt-get update && sudo apt-get install -y git jq curl
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER && exit      # log in again
```
4. Deploy:
```bash
ssh -i key.pem ubuntu@<EC2-PUBLIC-IP>
git clone https://github.com/<you>/semester-research-devops.git && cd semester-research-devops
cp .env.example .env && nano .env           # APP_SECRET=<random>, CORS_ORIGIN=http://<EC2-PUBLIC-IP>, FRONTEND_PORT=80
docker compose up -d --build && docker compose ps
bash scripts/e2e.sh
```
5. Browser: `http://<EC2-PUBLIC-IP>` → Register/Login/Predict. **SCREENSHOT: URL bar with the IP + prediction result.** Also open `http://<EC2-PUBLIC-IP>:8080/api/health`.
6. Note build time, start-up time, memory (`docker stats --no-stream`) and put them in `paper/body.tex`.

## Step 6 — Ansible on the EC2 box (10 min)
```bash
sudo apt-get install -y ansible
ansible-galaxy collection install community.docker
cd ~/semester-research-devops/ansible
ansible-playbook install_monitoring.yml | tee ~/ansible-run1.txt
ansible-playbook install_monitoring.yml | tee ~/ansible-run2.txt    # shows changed=0 → idempotent
```
Copy both outputs into `docs/ansible-output.txt` and screenshot the terminal. Commit and push (`git pull` first if needed).

## Step 7 — Paper (20 min)
1. overleaf.com → New Project → Upload Project → zip the `paper/` folder. Set main file `main.tex` (it uses the official IEEEtran class).
2. Fix every red `[FILL]`, recompile, download PDF → rename `Journal_Manuscript.pdf` → replace `paper/Journal_Manuscript.pdf`.
   (The PDF shipped here is only a layout preview made without IEEEtran — **replace it**.)
3. If your journal is Springer/Elsevier/ACM, paste `body.tex` into that journal's template instead.

## Step 8 — Final commit & submit
```bash
git add -A && git commit -m "Add evidence, paper PDF, Ansible output" && git push
```
**Submit (deadline 19 Dec 2026, 11:59 PM):**
1. **GitHub repository link** (public, or give the examiner access).
2. **Project PDF** containing: title/name; the README sections 1–6; and screenshots —
   | Module | Evidence to include |
   |---|---|
   | 1 | repo page + branches, `dataset/` folder, `backend-ci.yml` & `frontend-ci.yml`, 2 green runs |
   | 2 | PHP + frontend Dockerfiles, `compose.yaml`, `docker compose ps`, `docker images` |
   | 3 | UI with PHP + model response, `integration-e2e.yml` file + green run log |
   | 4 | live EC2 URL/IP screenshot, Security Group rules, instance details |
   | 5 | `ansible/` files + playbook output, `paper/` folder on GitHub, compiled PDF |
3. Be ready to show the live EC2 URL in the demo — keep the instance running until marked.
