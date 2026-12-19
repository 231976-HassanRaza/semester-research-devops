# South Punjab Rain Prediction — End-to-End DevOps & Reproducible Research Capstone

> **Student:** Hassan Raza • Roll No. 231976 • BSSE Semester VII (Fall 2026) • Stack: PHP + Angular + Flask ML • GitHub Actions • Docker Compose • AWS EC2 • Ansible • Overleaf (IEEE)
> **Repository:** https://github.com/231976-HassanRaza/semester-research-devops  **Live URL:** http://3.107.88.10

## 1. Research Contribution & Dataset
- **Title:** Reproducible Next-Day Rain Prediction for South Punjab with a PHP–Angular–Flask DevOps Pipeline
- **Problem:** binary classification — will it rain tomorrow (≥ 1 mm) in one of 10 South Punjab cities, from today's weather, 3 lag days and rolling features. Rain days are ~10 % of days (class imbalance).
- **Baseline paper:** H. Farman, M. A. Hussain, S. Shaikh, S. Hassan and S. R. Hassan, "Dual framework for rainfall prediction: a multi-seed machine and deep learning evaluation across Pakistan's climatic regimes," *Scientific Reports*, vol. 16, art. 20031, 2026, doi:10.1038/s41598-026-50979-0.
- **Approved novel contribution:** South Punjab ERA5 dataset + leakage-free chronological evaluation + one Random Forest pipeline (impute → scale → one-hot city → RF) served through a PHP API, packaged and deployed end to end.
- **Dataset:** `dataset/model_ready.csv` (21,620 rows × 73 cols, 16 MB), `dataset/raw_daily.csv` (36 raw variables), rebuilt by `dataset/build_dataset.py` from Open-Meteo ERA5 (2020-2025, 10 cities). Data dictionary: [`dataset/DATA_DICTIONARY.md`](dataset/DATA_DICTIONARY.md).
- **Split:** train 2020-22 (10,670) • validation 2023 (3,650) • test 2024-25 (7,300), no shuffling.
- **Test metrics:** accuracy 0.908 (always-no-rain baseline 0.900) • precision 0.586 • recall 0.298 • F1 0.395 • **ROC-AUC 0.866**. Full numbers in [`docs/metrics.json`](docs/metrics.json).

## 2. Multi-Technology Architecture
```mermaid
flowchart LR
  U[Browser] -->|HTTP :80| FE[Angular + nginx<br/>rain-frontend]
  FE -->|/api/*| PHP[PHP 8.3 REST API<br/>rain-php :80 / 8080]
  U -.->|CORS API calls :8080| PHP
  PHP -->|POST /predict<br/>Docker network| ML[Flask + scikit-learn<br/>rain-ml :5000]
  PHP --- DB[(SQLite volume)]
```
Angular calls only the PHP API (`/api/register`, `/api/login`, `/api/cities`, `/api/predict`, `/api/predictions`). The PHP tier owns users/sessions (HMAC-signed bearer tokens), the city catalogue, CORS and prediction history, and forwards validated feature vectors to the internal Flask research model. All three containers share the `rain-net` bridge network.

```
semester-research-devops/
├── backend-php/   ml-service/   frontend/   dataset/   ansible/   paper/   scripts/   docs/
├── .github/workflows/{backend-ci,frontend-ci,integration-e2e}.yml
├── compose.yaml   .env.example   README.md
```

## 3. Local & Docker Compose Guide
**Docker Compose (recommended — one command):**
```bash
cp .env.example .env            # edit APP_SECRET; set FRONTEND_PORT=4200 if port 80 is busy
docker compose up -d --build    # builds + starts PHP, ML and frontend together
docker compose ps
bash scripts/e2e.sh             # optional: run the end-to-end checks (needs curl + jq)
bash scripts/tag-images.sh      # adds :latest next to :v1.0.0
docker compose down
```
Open `http://localhost` (or `:4200`) → Register → Log in → *Load sample* → *Run prediction*.

**Without Docker (3 terminals):**
```bash
# 1) ML service
pip install -r ml-service/requirements.txt && cd ml-service && python app.py
# 2) PHP API (needs PHP 8.3 + Composer)
cd backend-php && composer install && ML_SERVICE_URL=http://127.0.0.1:5000 php -S 127.0.0.1:8080 -t public public/index.php
# 3) Frontend
cd frontend && npm ci && npx ng serve --proxy-config proxy.conf.json
```
Tests: `cd backend-php && composer lint && composer stan && vendor/bin/phpunit` • `cd frontend && npm run lint && npm run test:ci` • `python -m pytest ml-service/tests`.
Rebuild data/model (optional): `python dataset/build_dataset.py` then `python ml-service/train_model.py`.

## 4. Decoupled & Combined CI/CD Evidence
| Pipeline | File | Trigger | Steps |
|---|---|---|---|
| 1 Backend | `backend-ci.yml` | only `backend-php/**` | composer install → `php -l` → PHPStan → PHPUnit → artifacts |
| 2 Frontend | `frontend-ci.yml` | only `frontend/**` | npm ci → ESLint + tsc → unit tests → production build |
| 3 Integration | `integration-e2e.yml` | every push/PR | compose up all containers → curl/jq E2E → deploy job `needs: e2e` |

**Pipeline 1: Backend CI (green)**

<img width="643" height="157" alt="image" src="https://github.com/user-attachments/assets/f6ab6c49-996d-4631-8dcc-eb98942f93c9" />


**Pipeline 2: Frontend CI (green)**

<img width="643" height="136" alt="image" src="https://github.com/user-attachments/assets/3060d292-8a9e-45a2-8a38-634957500101" />


**Pipeline 3: Integration E2E (green, all 11 checks passed)**

<img width="643" height="332" alt="image" src="https://github.com/user-attachments/assets/4d69d6dd-bf5b-4835-9048-320497084b1b" />





## 5. AWS EC2 & Ansible Proof-of-Work
- **Instance:** t3.small (2 vCPU, 2 GiB RAM), Ubuntu Server 24.04 LTS, 8 GB root volume, region ap-southeast-2 (Sydney), Docker Engine + Compose plugin.
- **Security group inbound:** 22/tcp (My IP only), 80/tcp (0.0.0.0/0), 8080/tcp (0.0.0.0/0).
- **Live URL:** http://3.107.88.10 (PHP API health: http://3.107.88.10:8080/api/health)
- **Ansible:** `cd ansible && ansible-galaxy collection install -r requirements.yml && ansible-playbook install_monitoring.yml`. The full raw output of both runs is in [`docs/ansible-output.txt`](docs/ansible-output.txt): run 1 `changed=2` per container, run 2 `changed=0` (idempotent).

**EC2 instance**

<img width="643" height="323" alt="image" src="https://github.com/user-attachments/assets/49f377dc-8cb1-4c20-b686-e198561f0233" />


**Security Group inbound rules**

<img width="643" height="325" alt="image" src="https://github.com/user-attachments/assets/ad762555-3034-4048-ab8a-ed72a5f1937f" />


**Live public URL**

<img width="3837" height="2097" alt="image" src="https://github.com/user-attachments/assets/869ec2b0-e090-4a7d-8c71-d56fc3de2927" />


**Ansible run 1 (packages installed)**

<img width="643" height="616" alt="image" src="https://github.com/user-attachments/assets/b9eb7a4f-4229-4e1d-86d1-9041140e75c3" />


**Ansible run 2 (idempotent, changed=0)**

<img width="643" height="656" alt="image" src="https://github.com/user-attachments/assets/754b9543-c2ea-4147-aa01-596761a265d8" />


## 6. Research Manuscript & Citation
- Compiled PDF: [`paper/Journal_Manuscript.pdf`](paper/Journal_Manuscript.pdf) • LaTeX source: [`paper/main.tex`](paper/main.tex) + `body.tex` + `refs.bib`.
- Target journal/format: IEEE (IEEEtran template).
- Citation: Hassan Raza (Air University Islamabad), "Reproducible Next-Day Rain Prediction for South Punjab with a PHP–Angular–Flask DevOps Pipeline," manuscript, 2026.

## Limitations
Teaching prototype, not an official forecast. ERA5 is modelled reanalysis (~25 km grid), not rain-gauge data; recall on rain days is low at the 0.5 threshold. The ML tier uses Flask's built-in server.
