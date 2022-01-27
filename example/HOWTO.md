# Dev environment with example data

This docker setup is supposed to get a running system for local development.

## Run locally

* Compose Docker containers:
  ~~~
  cd example
  docker-compose up -d
  ~~~

* Open [localhost:8080](http://localhost:8080) in your browser \
  Normal user login: `demo:demo`. Admin user login: `meier:asdf`

## Additonal information

### Inspect database
Open [localhost:8888](http://localhost:8888) in your browser for phpmyadmin \
Login: `elkato:elkato`

Alternatively, you can connect to the database using the command like tool `mysql`:
~~~
docker-compose db mysql -u elkato -pelkato elkato
~~~

### View logs

Elkato application log files are mounted into your local machine. You can access them by simply navigate to:
~~~
cd example
cd log
~~~
View apache webserver logs:
~~~
docker-compose logs www
~~~
View database logs:
~~~
docker-compose logs db
~~~


### Live reloading
The repository's source code is mounted into the docker containers. That means, changes of code take effect immediately after refreshing the browser.

However, when configuration of php and database is change, you have to reset the containers.

### Reset containers

* Stop Docker containers:
  ~~~
  docker-compose down
  ~~~
* Delete persited volumes:
  ~~~
  docker volume prune
  ~~~
* Rebuild container images:
  ~~~
  docker-compose build
  ~~~
