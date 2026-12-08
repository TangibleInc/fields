#!/usr/bin/env bash
#
# We use wp-env to run PHPUnit and E2E tests, which rely on
# github behind the scene
#
# This script archive /var/lib/docker, so wp-env finds the images
# and build cache from a previous run instead of downloading everything
#
# Usage: docker-cache.sh load|save

set -e

ARCHIVE=~/docker-cache.tar.zst

load() {
  sudo service docker stop

  # Without the containerd image store, images and build cache all live in /var/lib/docker
  (sudo cat /etc/docker/daemon.json 2>/dev/null || echo '{}') \
    | jq '.features["containerd-snapshotter"] = false' \
    | sudo tee /etc/docker/daemon.json > /dev/null

  if [ -f "$ARCHIVE" ]; then
    sudo rm -rf /var/lib/docker
    sudo mkdir /var/lib/docker
    sudo tar -C /var/lib/docker --xattrs --xattrs-include='*' -I zstd -xf "$ARCHIVE"
  fi

  sudo service docker start
}

save() {
  # No containers or volumes in the archive, so no stale WordPress database
  bun run stop
  docker volume prune -af

  sudo service docker stop
  sudo tar -C /var/lib/docker --xattrs --xattrs-include='*' -I 'zstd -T0' -cf "$ARCHIVE" .
  sudo chown "$USER" "$ARCHIVE"

  ls -lh "$ARCHIVE"
}

"$1"
