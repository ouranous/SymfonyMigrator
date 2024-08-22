 #!/bin/sh
echo '------------------------- git reset -------------------------------------'
git reset --hard
echo '------------------------- pull from git -------------------------------------'
git pull origin master
echo '------------------------- update database -----------------------------------'
read -p "Composer update (y/n) [n]? " answer
case ${answer:0:1} in
    y|Y )
        php -d memory_limit=-1 app/console doctrine:schema:update --force
    ;;
    * )
        echo No database update
    ;;
esac
echo '------------------------- clear cache ----------------------------------'
echo '------------------------- clear prod cache ----------------------------------'
php -d memory_limit=-1 bin/console cache:clear --env=prod
echo '------------------------- clear dev cache -----------------------------------'
php -d memory_limit=-1 bin/console cache:clear
chmod -R 777 var/cache
echo '------------------------- update succesful  ---------------------------------'
