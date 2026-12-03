npm run build
php artisan portfolio:export
git add .
git commit -m "update portfolio"
git push origin main
git push origin "$(git subtree split --prefix dist main):gh-pages" --force