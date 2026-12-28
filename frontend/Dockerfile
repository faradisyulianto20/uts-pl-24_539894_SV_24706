# ==============================================================
# Frontend Dockerfile – Vue.js Multi-Stage Build
# Stage 1: Build dengan Node.js (versi spesifik, bukan latest)
# ==============================================================
FROM node:22.24.0-alpine AS builder

WORKDIR /app

# Cache layer: salin package.json dan package-lock.json terlebih dahulu
COPY package*.json ./
RUN npm ci

# Salin source code
COPY . .

# Argument VITE_API_BASE jika ingin disesuaikan saat build
ARG VITE_API_BASE=/api
ENV VITE_API_BASE=${VITE_API_BASE}

# Jalankan build Vue (menghasilkan folder dist/)
RUN npm run build

# ==============================================================
# Stage 2: Production Nginx Server (versi spesifik, bukan latest)
# Image akhir bersih tanpa node_modules
# ==============================================================
# Varian unprivileged: Nginx berjalan sebagai user biasa, bukan root
FROM nginxinc/nginx-unprivileged:1.30.6-alpine AS runner

# Tambal paket Alpine yang belum dibangun ulang di image resmi.
# Paket nginx sendiri dikunci image di 1.30.6-r1 sehingga tidak ikut naik.
# Butuh root sebentar, lalu kembali ke user nginx di bagian akhir.
USER root
RUN apk upgrade --no-cache

# Image unprivileged belum menerbitkan 1.30.9, yang menambal celah nginx 1.30.6
# (temuan ZAP 20020). Modul bawaan tidak dipakai dan mengunci versi lama,
# jadi dilepas sebelum paket nginx dinaikkan dari repo resmi nginx.org.
RUN apk del --no-cache nginx-module-geoip nginx-module-image-filter \
        nginx-module-njs nginx-module-xslt \
    && apk add --no-cache -X https://nginx.org/packages/alpine/v3.24/main nginx=1.30.9-r1

# Salin konfigurasi Nginx reverse proxy
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Salin artefak hasil build dari stage 1 ke web root Nginx
COPY --from=builder /app/dist /usr/share/nginx/html

# Port di atas 1024, sehingga tidak butuh hak root
EXPOSE 8080

# Ditulis eksplisit agar terlihat oleh pembaca dan pemindai (Trivy DS-0002)
USER nginx

CMD ["nginx", "-g", "daemon off;"]
