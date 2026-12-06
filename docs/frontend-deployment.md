# Frontend deployment (Laravel Mix)

Source code and the npm lockfile are tracked. JavaScript chunks, entry bundles, globals.css and mix-manifest.json are generated, not tracked. Build on every deployment. Do not manually patch generated bundles; fix Vue/JS source and rebuild.

## First deployment after untracking

In the existing deployment checkout, before pulling, discard **only** local changes to the previously tracked generated files. This command also works on future deploys (it does nothing once the files are untracked):

```bash
set -e
git fetch origin main
git ls-files -z -- public/js/bundle/ public/js/main.min.js public/js/login.min.js public/css/globals.css public/mix-manifest.json | xargs -0 -r git restore --source=HEAD --staged --worktree --
git merge --ff-only origin/main
npm ci --legacy-peer-deps --include=dev --ignore-scripts
NODE_OPTIONS="--openssl-legacy-provider --max-old-space-size=4096" npm run production
node scripts/verify-frontend-build.cjs
```

Run the existing Laravel dependency/migration/cache/worker steps as required. On the first transition, Git removes the old tracked bundles; use maintenance mode or a staged release to avoid serving missing assets before the new build finishes. Do not deploy if the build or verification fails. Node 22 is used by CI for compatibility with the current lockfile and legacy Webpack configuration. Retain existing static assets (images, fonts, hand-written CSS); this change intentionally does not remove them. No database schema changes are introduced here.

The legacy Mix dependency tree includes node-sass 4, whose native install script requires an unsupported toolchain. The project explicitly uses Dart Sass in webpack.mix.js. Install with --ignore-scripts to avoid that unused native installer; the CI production compilation validates this assumption. Do not remove this option without upgrading the dependency tree.
