#!/usr/bin/env bash
# orchestra/sidekick cannot parse PHPUnit's version "14.0-dev" (it builds "14.0-dev.0"). The exception makes the
# children that FilesystemTest::testSharedGet forks run the rest of the suite. Released versions are not affected.
set -eu
file=vendor/orchestra/sidekick/src/functions.php
sed -i "s/=> .sprintf('%s.0', Version::id()),/=> strtok(Version::id(), '-').'.0',/" "$file"
grep -q "strtok(Version::id(), '-').'.0'," "$file"
