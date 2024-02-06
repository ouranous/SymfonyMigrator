 #!/bin/sh
rm -R .idea/
echo ".idea/*" >> .gitignore
git commit -am "remove .idea"