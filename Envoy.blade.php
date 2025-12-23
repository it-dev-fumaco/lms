@servers([
    'production' => ['root@213.163.206.56'],
])

@task('deploy', ['on' => 'production'])
    cd /var/www/fumaco-lms
    git pull origin shopee
    npm ci && npm run vite:build
    systemctl restart php-fpm
    systemctl restart nginx
@endtask
