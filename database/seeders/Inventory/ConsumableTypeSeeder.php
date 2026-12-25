<?php

namespace Database\Seeders\Inventory;

class ConsumableTypeSeeder extends InventoryDataSeeder
{
  const TABLE = 'consumable_types';

  protected $data = [
    ['id' => 11, 'title' => 'Resistors', 'description' => 'Various types of resistors', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2021-07-04 15:21:03'],
    ['id' => 14, 'title' => 'Capacitors', 'description' => 'Various types of capacitors', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2021-07-04 15:21:03'],
    ['id' => 18, 'title' => 'Diodes', 'description' => 'Various types of diodes', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2021-07-04 15:21:03'],
    ['id' => 23, 'title' => 'LEDs', 'description' => 'Light Emitting Diodes', 'thumb' => '1656727926.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:12:06'],
    ['id' => 25, 'title' => 'IC Bases', 'description' => 'Allows the user to connect the ICs with the circuits', 'thumb' => '1656728124.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:15:24'],
    ['id' => 26, 'title' => 'Circuit Wires', 'description' => 'A type of conductor, a material that conducts electricity', 'thumb' => '1656728217.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:16:58'],
    ['id' => 30, 'title' => 'ICs', 'subtitle' => 'Integrated Circuits', 'description' => 'An integrated circuit (IC), also called a microelectronic circuit, microchip, or chip, is an assembly of electronic components, fabricated as a single unit, in which miniaturized active devices (e.g., transistors and diodes) and passive devices (e.g., capacitors and resistors)', 'thumb' => '1656728542.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:22:22'],
    ['id' => 34, 'title' => 'Voltage Regulators', 'description' => 'Voltage Regulators', 'thumb' => '1656728672.png', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:24:32'],
    ['id' => 35, 'title' => 'Transistors', 'description' => 'Various types of transistors', 'thumb' => '1656728778.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:26:18'],
    ['id' => 36, 'title' => 'Crystal Oscillators', 'description' => 'A crystal oscillator is an electronic oscillator that makes use of crystal as a frequency selective element to obtain an inverse piezoelectric effect', 'thumb' => '1656728855.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:27:36'],
    ['id' => 37, 'title' => 'Switches', 'description' => 'Various kinds of switches', 'thumb' => '1656728991.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:29:51'],
    ['id' => 39, 'title' => 'Ports', 'description' => 'Different kinds of ports to interconnect devices', 'thumb' => '1656745872.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 07:11:12'],
    ['id' => 43, 'title' => 'Connectors', 'description' => 'Different types of connectors used to connect electronic components together', 'created_at' => '2022-07-02 02:38:23', 'updated_at' => '2022-07-02 02:38:23'],
    ['id' => 12, 'parent_id' => 11, 'title' => 'Through Hole Resistors (1/4W)', 'description' => 'Through-hole resistors', 'thumb' => '1656727479.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:04:53'],
    ['id' => 13, 'parent_id' => 11, 'title' => 'SMD Resistors (1206)', 'description' => 'Surface-mount Resistors, with the form factor of 1206', 'thumb' => '1656727431.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:03:51'],
    ['id' => 15, 'parent_id' => 14, 'title' => 'Electrolytic Capacitors (16V)', 'description' => '16V Electrolyte capacitors', 'thumb' => '1656727560.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:06:00'],
    ['id' => 16, 'parent_id' => 14, 'title' => 'Ceramic Capacitors', 'description' => 'Ceramic capacitors of various values', 'thumb' => '1656727604.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:06:44'],
    ['id' => 17, 'parent_id' => 14, 'title' => 'SMD Capacitors (1206)', 'description' => 'Surface-mount capacitors of the form factor 1206', 'thumb' => '1656727698.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:08:18'],
    ['id' => 19, 'parent_id' => 18, 'title' => 'Rectifier Diodes', 'description' => 'Various values of Rectifier Diodes', 'thumb' => '1656727743.png', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:09:03'],
    ['id' => 20, 'parent_id' => 18, 'title' => 'Zener Diodes', 'description' => 'Various values of Zener Diodes', 'thumb' => '1656727802.png', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:10:02'],
    ['id' => 22, 'parent_id' => 43, 'title' => 'Headers', 'description' => 'a form of electrical connector', 'thumb' => '1656745253.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 07:00:53'],
    ['id' => 27, 'parent_id' => 26, 'title' => 'Single-core Wires', 'description' => 'Wires that have a single core', 'thumb' => '1656728275.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:17:55'],
    ['id' => 28, 'parent_id' => 26, 'title' => 'Wires (14/0.30mm)', 'subtitle' => 'Auto wire', 'description' => 'Wires that have 14 cores and a cross-area of 0.30mm^2', 'thumb' => '1656728356.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:19:16'],
    ['id' => 29, 'parent_id' => 26, 'title' => 'Circuit Wires', 'description' => 'An electrical wire is a type of conductor, which is a material that conducts electricity', 'thumb' => '1656728419.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:20:19'],
    ['id' => 31, 'parent_id' => 30, 'title' => 'Logic ICs', 'description' => 'Logic Integrated Circuits (Logic gates)', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:22:44'],
    ['id' => 32, 'parent_id' => 30, 'title' => '74 Series ICs', 'subtitle' => '74xxx Series ICs', 'description' => '74xxx Series Integrated Circuits', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:23:23'],
    ['id' => 33, 'parent_id' => 30, 'title' => 'Other ICs', 'description' => 'Integrated Circuits', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:23:36'],
    ['id' => 38, 'parent_id' => 37, 'title' => 'DIP Switches', 'subtitle' => 'Dual Inline Packaged switches', 'description' => 'Dual Inline Packaged switches', 'thumb' => '1656729066.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:31:07'],
    ['id' => 40, 'parent_id' => 11, 'title' => 'Trimmer Potentiometers', 'subtitle' => 'Trim Pots', 'description' => 'Variable Resistors', 'thumb' => '1656743980.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:34:42'],
    ['id' => 41, 'parent_id' => 43, 'title' => 'PCB Terminals', 'description' => 'PCB terminal blocks are modular, insulated devices that mount on printed circuit boards (PCBs) and secure two or more wires together', 'thumb' => '1656729359.jpg', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:38:55'],
    ['id' => 42, 'parent_id' => 43, 'title' => 'Screw Terminals', 'description' => 'Screw connectors or screw terminals are commonly used concurrently with ring connectors, rectangular connectors, spade connectors, or bare wire', 'created_at' => '2021-07-04 15:20:56', 'updated_at' => '2022-07-02 02:38:40'],
    ['id' => 44, 'parent_id' => 37, 'title' => 'Toggle Switches', 'description' => 'A toggle switch is a type of electrical switch that is actuated by moving a lever back and forth to open or close an electrical circuit', 'thumb' => '1656730311.jpg', 'created_at' => '2022-07-02 02:51:51', 'updated_at' => '2022-07-02 02:51:51'],
  ];
}
