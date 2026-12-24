<?php

namespace Database\Seeders\Inventory;

class EquipmentTypeSeeder extends InventoryDataSeeder
{
  const TABLE = 'equipment_types';

  protected $data = [
    ['id' => 11, 'title' => 'Hand Tools', 'description' => 'Nonelectrical tools that used to make physical changes to objects.', 'thumb' => '1656746788.jpg', 'created_at' => '2021-08-04 15:23:56', 'updated_at' => '2021-08-04 15:25:03'],
    ['id' => 12, 'title' => 'Power Tools', 'description' => 'Electrical tools and machines that used to make physical changes to objects.', 'thumb' => '1656746798.jpg', 'created_at' => '2021-08-04 15:24:54', 'updated_at' => '2021-08-04 15:24:54'],
    ['id' => 13, 'title' => 'Safety Equipment', 'description' => 'Wearable equipment which are used for the protection of life and to avoid injuries.', 'thumb' => '1656746809.jpg', 'created_at' => '2021-08-04 15:27:16', 'updated_at' => '2021-08-04 15:27:16'],
    ['id' => 14, 'title' => 'Soldering Tools', 'description' => 'Tools that are related to soldering', 'thumb' => '1656746819.jpg', 'created_at' => '2021-08-04 16:10:20', 'updated_at' => '2021-08-04 16:10:20'],
    ['id' => 15, 'title' => 'Measuring Instruments', 'subtitle' => 'Physical Measurements', 'description' => 'Tools that are used to take measurements', 'thumb' => '1656746829.png', 'created_at' => '2021-08-04 16:11:20', 'updated_at' => '2021-08-04 16:11:35'],
    ['id' => 30, 'title' => 'Custom Made Equipment', 'created_at' => '2022-09-22 18:28:59', 'updated_at' => '2022-09-22 18:28:59'],
    ['id' => 31, 'title' => 'Other', 'created_at' => '2022-09-22 18:29:55', 'updated_at' => '2022-09-22 18:29:55'],
    ['id' => 17, 'parent_id' => 11, 'title' => 'Screwdrivers', 'description' => 'A screwdriver is a tool, manual or powered, used for driving screws. A typical simple screwdriver has a handle and a shaft, ending in a tip the user puts into the screw head before turning the handle.', 'thumb' => '1629005722.jpg', 'created_at' => '2021-08-15 05:33:05', 'updated_at' => '2021-08-15 05:45:03'],
    ['id' => 18, 'parent_id' => 11, 'title' => 'Pliers', 'description' => 'Pliers are a hand tools used to hold objects firmly', 'thumb' => '1629006269.jpg', 'created_at' => '2021-08-15 05:44:29', 'updated_at' => '2021-08-15 05:44:29'],
    ['id' => 21, 'parent_id' => 11, 'title' => 'Clamps', 'description' => 'A brace, band, or clasp for strengthening or holding things together', 'thumb' => '1629008372.jpg', 'created_at' => '2021-08-15 06:19:33', 'updated_at' => '2021-08-15 06:19:33'],
    ['id' => 22, 'parent_id' => 11, 'title' => 'Cutters and Saws', 'description' => 'Used to cut or separate the workpiece', 'thumb' => '1629008575.jpg', 'created_at' => '2021-08-15 06:22:55', 'updated_at' => '2021-08-15 07:33:08'],
    ['id' => 23, 'parent_id' => 11, 'title' => 'Hammers', 'description' => 'Hammer is a standard hand tool that is mostly used for striking objects', 'thumb' => '1629008659.jpg', 'created_at' => '2021-08-15 06:24:19', 'updated_at' => '2021-08-15 06:24:19'],
    ['id' => 25, 'parent_id' => 11, 'title' => 'Files', 'description' => 'A file is a tool used to remove fine amounts of material from a workpiece', 'thumb' => '1629630206.jpg', 'created_at' => '2021-08-22 11:03:26', 'updated_at' => '2021-08-22 11:03:26'],
    ['id' => 27, 'parent_id' => 11, 'title' => 'Wrenches', 'description' => 'A wrench or spanner is a tool used to provide grip and mechanical advantage in applying torque to turn objects', 'thumb' => '1655880945.jpg', 'created_at' => '2022-06-22 06:55:45', 'updated_at' => '2022-06-22 06:55:45'],
    ['id' => 28, 'parent_id' => 11, 'title' => 'Sockets', 'description' => 'Sockets are tools used to tighten mechanical fasteners. They fit over the head of the fastener to provide torque.', 'thumb' => '1655881186.jpg', 'created_at' => '2022-06-22 06:59:46', 'updated_at' => '2022-06-22 07:00:48'],
    ['id' => 29, 'parent_id' => 12, 'title' => 'Tool Accessories', 'created_at' => '2022-06-25 12:51:37', 'updated_at' => '2022-06-25 12:51:37'],
    ['id' => 19, 'parent_id' => 27, 'title' => 'Combination Wrenches', 'description' => 'A wrench or spanner is a tool used to provide grip and mechanical advantage in applying torque to turn objects', 'thumb' => '1655880773.jpg', 'created_at' => '2021-08-15 05:47:05', 'updated_at' => '2022-06-22 06:58:50'],
    ['id' => 20, 'parent_id' => 28, 'title' => 'Half Inch Sockets', 'subtitle' => '1/2" Sockets', 'description' => 'Half Inch Sockets are a range of metric sockets that come with a 0.5-inch box type head. There are a set of sockets and accessories available in this family of tools.', 'thumb' => '1655880450.jpg', 'created_at' => '2021-08-15 05:53:12', 'updated_at' => '2022-06-22 07:00:02'],
    ['id' => 24, 'parent_id' => 28, 'title' => 'Quarter Inch Sockets', 'created_at' => '2021-08-17 11:26:40', 'updated_at' => '2022-06-22 07:00:17'],
    ['id' => 26, 'parent_id' => 27, 'title' => 'Double Open Wrenches', 'description' => 'A wrench or spanner is a tool used to provide grip and mechanical advantage in applying torque to turn objects', 'thumb' => '1655880526.jpg', 'created_at' => '2021-08-15 05:47:05', 'updated_at' => '2022-06-22 06:58:08'],
  ];
}
