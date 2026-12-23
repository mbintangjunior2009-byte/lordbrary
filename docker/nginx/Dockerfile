FROM nginx:1.27-alpine

# Remove default config and copy project configs.
RUN rm /etc/nginx/conf.d/default.conf

# The compose file sets the config via NGINX_CONF_FILE env or bind-mount.
# Default: prod.conf.
ARG NGINX_CONF=prod.conf
COPY ${NGINX_CONF} /etc/nginx/conf.d/default.conf
