#!/usr/bin/env bash
# End-to-end test against the RUNNING compose stack (curl + jq). Exits non-zero on the first failed assertion.
set -euo pipefail
WEB="${WEB_URL:-http://localhost:${FRONTEND_PORT:-80}}"
API="${API_URL:-http://localhost:${PHP_API_PORT:-8080}}"
EMAIL="e2e$(date +%s)@example.com"
PASS="Passw0rd-e2e"
ok()   { echo "PASS: $1"; }
fail() { echo "FAIL: $1"; exit 1; }

for i in $(seq 1 30); do curl -fs "$API/api/health" >/dev/null && break || sleep 2; done
H=$(curl -fs "$API/api/health"); [ "$(echo "$H" | jq -r .ml_service)" = "up" ] && ok "PHP API healthy and ML service reachable" || fail "health: $H"

curl -fs "$WEB/" | grep -qi "<app-root" && ok "Frontend serves the Angular app" || fail "frontend index"

[ "$(curl -fs "$WEB/api/cities" | jq '.cities | length')" = "10" ] && ok "Catalog list through frontend proxy (10 cities)" || fail "catalog"
[ "$(curl -fs "$API/api/cities/multan" | jq -r .name)" = "Multan" ] && ok "Catalog detail" || fail "city detail"

CORS=$(curl -fsi -X OPTIONS "$API/api/predict" -H "Origin: http://example.org" -H "Access-Control-Request-Method: POST" | tr -d '\r' | grep -i '^access-control-allow-origin' || true)
[ -n "$CORS" ] && ok "CORS header present ($CORS)" || fail "CORS header missing"

CODE=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$API/api/predict" -H 'Content-Type: application/json' -d '{}')
[ "$CODE" = "401" ] && ok "Predict without login rejected (401)" || fail "expected 401, got $CODE"

CODE=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$API/api/register" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"$PASS\"}")
[ "$CODE" = "201" ] && ok "Registration (201)" || fail "register got $CODE"

TOKEN=$(curl -fs -X POST "$API/api/login" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"$PASS\"}" | jq -r .token)
[ -n "$TOKEN" ] && [ "$TOKEN" != "null" ] && ok "Login returned token" || fail "login"

RES=$(curl -fs -X POST "$WEB/api/predict" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' --data @ml-service/test_payload.json)
echo "$RES" | jq -e 'has("prediction") and (.rain_probability >= 0 and .rain_probability <= 1)' >/dev/null && ok "Research model inference via PHP: $(echo "$RES" | jq -c '{label,rain_probability}')" || fail "predict: $RES"

[ "$(curl -fs "$API/api/predictions" -H "Authorization: Bearer $TOKEN" | jq '.predictions | length')" -ge 1 ] && ok "Result stored and listed in history" || fail "history"

CODE=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$API/api/predict" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"city":"Multan"}')
[ "$CODE" = "400" ] && ok "Incomplete feature set rejected by model service (400)" || fail "expected 400, got $CODE"
echo "ALL E2E CHECKS PASSED"
