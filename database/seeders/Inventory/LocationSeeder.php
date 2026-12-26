<?php

namespace Database\Seeders\Inventory;

class LocationSeeder extends InventoryDataSeeder
{
  const TABLE = 'inventory_locations';

  // A parent comes before its children, so the foreign key holds
  protected $data = [
    ['id' => 1, 'title' => 'MakerSpace'],
    ['id' => 2, 'parent_id' => 1, 'title' => 'Measuring Station A', 'created_at' => '2022-07-09 17:47:50', 'updated_at' => '2022-07-09 17:47:50'],
    ['id' => 3, 'parent_id' => 1, 'title' => 'Measuring Station B', 'created_at' => '2022-07-09 17:47:59', 'updated_at' => '2022-07-09 17:47:59'],
    ['id' => 4, 'parent_id' => 1, 'title' => 'Soldering Station', 'created_at' => '2022-07-09 17:48:14', 'updated_at' => '2022-07-09 17:48:14'],
    ['id' => 5, 'parent_id' => 1, 'title' => 'Testing Station', 'created_at' => '2022-07-09 17:48:25', 'updated_at' => '2022-07-09 17:48:25'],
    ['id' => 6, 'parent_id' => 1, 'title' => 'Assembling Station', 'created_at' => '2022-07-09 17:48:42', 'updated_at' => '2022-07-09 17:48:42'],
    ['id' => 7, 'parent_id' => 1, 'title' => '3D Printer Station', 'created_at' => '2022-07-09 17:49:22', 'updated_at' => '2022-07-09 17:49:22'],
    ['id' => 8, 'parent_id' => 1, 'title' => 'CNC Station', 'created_at' => '2022-07-09 17:49:35', 'updated_at' => '2022-07-09 17:49:35'],
    ['id' => 9, 'parent_id' => 1, 'title' => 'Component Drawer Rack', 'created_at' => '2022-07-09 17:50:09', 'updated_at' => '2022-07-09 17:50:09'],
    ['id' => 10, 'parent_id' => 1, 'title' => 'Machine Room', 'created_at' => '2022-07-09 17:49:04', 'updated_at' => '2022-07-09 17:49:04'],
    ['id' => 11, 'parent_id' => 5, 'title' => 'Drawer Rack', 'created_at' => '2022-07-09 17:55:29', 'updated_at' => '2022-07-09 17:55:29'],
    ['id' => 12, 'parent_id' => 10, 'title' => 'Wall Rack', 'created_at' => '2022-07-09 17:55:51', 'updated_at' => '2022-07-09 17:55:51'],
    ['id' => 13, 'parent_id' => 10, 'title' => 'Tools Board', 'created_at' => '2022-07-09 17:56:10', 'updated_at' => '2022-07-09 17:56:10'],
    ['id' => 14, 'parent_id' => 10, 'title' => 'Storage Bin Rack', 'created_at' => '2022-07-09 17:56:33', 'updated_at' => '2022-07-09 17:56:33'],
    ['id' => 15, 'parent_id' => 10, 'title' => 'Power Tools Rack', 'created_at' => '2022-07-09 17:56:51', 'updated_at' => '2022-07-09 17:56:51'],
    ['id' => 16, 'parent_id' => 10, 'title' => 'Safety Equipment Rack', 'created_at' => '2022-07-09 17:57:04', 'updated_at' => '2022-07-09 17:57:04'],
    ['id' => 17, 'parent_id' => 10, 'title' => 'Table A', 'created_at' => '2022-07-09 17:57:23', 'updated_at' => '2022-07-09 17:57:23'],
    ['id' => 18, 'parent_id' => 10, 'title' => 'Table B', 'created_at' => '2022-07-09 17:57:35', 'updated_at' => '2022-07-09 17:57:35'],
    ['id' => 19, 'parent_id' => 9, 'title' => 'Drawer 01', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 20, 'parent_id' => 9, 'title' => 'Drawer 02', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 21, 'parent_id' => 9, 'title' => 'Drawer 03', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 22, 'parent_id' => 9, 'title' => 'Drawer 04', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 23, 'parent_id' => 9, 'title' => 'Drawer 05', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 24, 'parent_id' => 9, 'title' => 'Drawer 06', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 25, 'parent_id' => 9, 'title' => 'Drawer 07', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 26, 'parent_id' => 9, 'title' => 'Drawer 08', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 27, 'parent_id' => 9, 'title' => 'Drawer 09', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 28, 'parent_id' => 9, 'title' => 'Drawer 10', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 29, 'parent_id' => 9, 'title' => 'Drawer 11', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 30, 'parent_id' => 9, 'title' => 'Drawer 12', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 31, 'parent_id' => 13, 'title' => 'Half Sockets Board', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 32, 'parent_id' => 6, 'title' => 'Screwdriver Rack', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 33, 'parent_id' => 6, 'title' => 'Double Open Wrench kit', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 34, 'parent_id' => 5, 'title' => 'Testing Accessories Set', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
    ['id' => 35, 'parent_id' => 5, 'title' => 'Power Supply Unit', 'created_at' => '2022-07-09 17:58:27', 'updated_at' => '2022-07-09 17:58:27'],
  ];
}
