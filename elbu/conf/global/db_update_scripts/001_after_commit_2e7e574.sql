#
# 2022-12-10 Fix: Make search for description use german2 collation
#

alter table `entry` modify `description` varchar(80)
                                         collate utf8mb4_german2_ci;
