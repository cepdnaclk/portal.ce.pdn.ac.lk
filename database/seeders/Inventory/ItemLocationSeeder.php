<?php

namespace Database\Seeders\Inventory;

use App\Domains\Inventory\Models\EquipmentItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Where the old system kept its equipment. It had locations for no other kind here.
 */
class ItemLocationSeeder extends Seeder
{
  /** location ID => equipment item IDs */
  private const LINKS = [
    2 => [1179],
    4 => [1016, 1091, 1110, 1111, 1112, 1113, 1114, 1115, 1116, 1117, 1118, 1119, 1123, 1177],
    5 => [1010, 1016, 1089, 1100, 1101, 1102, 1103, 1145, 1176, 1178, 1179],
    6 => [1009, 1010, 1011, 1013, 1016, 1078, 1079, 1080, 1089, 1090, 1091, 1092, 1093, 1113, 1114, 1122, 1128, 1142, 1145, 1160, 1161, 1162, 1172, 1176, 1177, 1180],
    12 => [1152, 1153, 1163, 1164],
    13 => [1001, 1002, 1003, 1004, 1005, 1006, 1007, 1008, 1009, 1010, 1011, 1012, 1013, 1014, 1015, 1016, 1017, 1018, 1019, 1020, 1021, 1022, 1023, 1024, 1025, 1026, 1027, 1028, 1029, 1030, 1031, 1032, 1033, 1034, 1035, 1036, 1037, 1150, 1170, 1173, 1174, 1175],
    15 => [1140, 1141, 1143, 1144],
    16 => [1120, 1121, 1122, 1123, 1124, 1125, 1126, 1127, 1128, 1129, 1130],
    17 => [1171, 1177],
    31 => [1038, 1039, 1040, 1041, 1042, 1043, 1044, 1045, 1046, 1047, 1048, 1049, 1050, 1051, 1052, 1053, 1054, 1055, 1056, 1057, 1058, 1059],
    32 => [1060, 1061, 1062, 1063, 1064, 1065, 1066, 1067, 1068, 1069, 1070, 1071, 1072, 1073, 1074, 1075, 1076, 1077],
    33 => [1081, 1082, 1083, 1084, 1085, 1086, 1087, 1088],
  ];

  public function run()
  {
    $rows = [];

    foreach (self::LINKS as $locationId => $itemIds) {
      foreach ($itemIds as $itemId) {
        $rows[] = ['location_id' => $locationId, 'item_type' => EquipmentItem::class, 'item_id' => $itemId];
      }
    }

    DB::table('inventory_item_locations')->insert($rows);
  }
}
