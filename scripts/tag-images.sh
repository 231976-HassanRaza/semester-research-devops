#!/usr/bin/env bash
# Adds the moving :latest tag next to the semantic version tag (e.g. v1.0.0) for every image.
set -euo pipefail
VERSION="${APP_VERSION:-v1.0.0}"
for img in rain-php rain-ml rain-frontend; do
  docker tag "$img:$VERSION" "$img:latest"
done
docker images | grep -E 'rain-(php|ml|frontend)'
