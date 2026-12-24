# Frontend Dockerfile — Static Bookstore Web + Nginx reverse proxy for local Docker Compose
# Build context: repository root (.)
FROM nginx:alpine

# Copy Nginx site config that proxies /api & /storage to backend container
COPY docker/nginx/frontend.conf /etc/nginx/conf.d/default.conf

# Copy static frontend files
COPY frontend/ /usr/share/nginx/html/

# In Docker Compose mode, route API calls through the same-origin Nginx proxy (/api)
RUN sed -i 's|const CONFIGURED_API_BASE_URL = "";|const CONFIGURED_API_BASE_URL = "/api";|' /usr/share/nginx/html/assets/js/api.js

EXPOSE 80
