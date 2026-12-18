# ---- build stage: production Angular bundle ----
FROM node:22-alpine AS build
WORKDIR /app
COPY package*.json .npmrc ./
RUN npm ci
COPY . .
RUN npm run build

# ---- runtime stage: nginx serves the bundle and proxies /api to the PHP service ----
FROM nginx:1.27
ENV BACKEND_URL=http://php-backend
COPY nginx.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html
EXPOSE 80
