@servers([
    'production' => ['root@213.163.206.56'],
])

@task('deploy', ['on' => 'production'])
    cd /var/www/fumaco-lms
    git pull origin shopee
    npm ci && npm run vite:build
@endtask
