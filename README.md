# elkato-Buchung

## Introduction

*elkato* stands for "eine Lösung für kleine Autoteiler-Organisationen", German for: "a solution for small carsharing organizations". elkato-Buchung is the web-based booking system part of it. It is a simple solution for station-based (as opposed to free-floating) carsharing where geolocation of available cars is not needed. It is used for managing shared use of cars and other similar or related resources (trailers, bike carriers, e-bikes, ...).

Carsharing users can:

* check availability of resources for a certain period of time
* create, change, and delete bookings (= reservations) for resources
* review their pending bookings

Carsharing managers can:

* maintain master data of users and resources
* export booking data for billing
* clarify cases of conflicts (e.g., accidental use of a wrong resource) by reviewing users' booking actions

Link to [elkato homepage](http://www.elkato.de) (German only)

## Requirements

On the webserver side:

* Apache Webserver (version 2.4 is supported, but other versions are likely to work, too)
* PHP >= 8.1
* MySQL/MariaDB database server

As client, just a web browser is needed.

## Installation

Currently, an installation instruction is available in German only. See [INSTALL.de.txt](./INSTALL.de.txt).

## License

elkato-Buchung is supplied under the GNU GENERAL PUBLIC LICENSE, Version 2, June 1991.
See [COPYING](./COPYING) for details.
