#!/usr/bin/env bash
#
# Defines the "vps" SSH host on the GitHub runner. The deploy workflow provides
# SSH_PRIVATE_KEY, KNOWN_HOSTS, SSH_HOST, SSH_USER and SSH_PORT.

set -euo pipefail
umask 077

mkdir -p ~/.ssh
printf '%s\n' "$SSH_PRIVATE_KEY" | tr -d '\r' > ~/.ssh/deploy_key
printf '%s\n' "$KNOWN_HOSTS" | tr -d '\r' > ~/.ssh/known_hosts
cat > ~/.ssh/config <<EOF
Host vps
  HostName $SSH_HOST
  User $SSH_USER
  Port $SSH_PORT
  IdentityFile ~/.ssh/deploy_key
  IdentitiesOnly yes
  BatchMode yes
  StrictHostKeyChecking yes
  ConnectTimeout 20
  ConnectionAttempts 3
  ServerAliveInterval 30
EOF
