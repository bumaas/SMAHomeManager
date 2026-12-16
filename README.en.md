# SMA Home Manager

[![Checks](https://github.com/bumaas/SMAHomeManager/actions/workflows/check.yml/badge.svg)](https://github.com/bumaas/SMAHomeManager/actions/workflows/check.yml)

🇩🇪 [Deutsche Version](README.md)

A Symcon module that reads the measurements of an SMA Energy Meter or Sunny Home Manager 2.0: grid import
and export at the grid connection as power and as meter reading, optionally per phase and with reactive and
apparent power. The values arrive every second straight from the home network, without a cloud and without
Sunny Portal. The module only reads, it changes nothing on the device.

## When do I need this?

**You have a photovoltaic system and want to see in Symcon whether power is being drawn from or fed into the grid.**
The module delivers both as power every second. You can use this to switch on loads when there is surplus
or to show the energy flows in the visualization.

**You want to evaluate import and export over days, months and years.**
The meter readings come directly from the meter in the SMA device. Logged in the archive as a counter, they
give daily, monthly and yearly values without any calculation on your part.

**You suspect an unbalanced load or voltage problems on one phase.**
Optionally the module shows L1, L2 and L3 separately, with power, current and voltage.

## Installation and first run

1. Install the module: from the Module Store ("SMA Home Manager") or in the module management with
   `https://github.com/bumaas/SMAHomeManager`.
2. Add an instance, type "SMA" in the quick filter and choose **SMA Home Manager Device**. Symcon then asks
   for the Multicast Socket the data arrives through. For the first device let it create a new one; the
   module fills in port and multicast address itself.
3. After one or two seconds the first values appear below the instance. The variable **Serial Number** shows
   which device they come from.

If all values stay at 0, the data does not reach Symcon. See [If no values arrive](#if-no-values-arrive).

## Settings

| Setting | What it does |
|---|---|
| Serial Number | Leave it empty as long as only one SMA device sends on the network. The instance then processes the data of every device. If two devices send, for example a Home Manager and an additional Energy Meter, the values jump back and forth between them. In that case enter the serial number and create a separate instance for the second device. |
| Show more detailed measurement channels (apparent power, reactive power) | Also creates reactive and apparent power with their meter readings, and the power factor. |
| Show single phases | Also creates the values per phase L1, L2 and L3, plus current and voltage per phase. |
| Extended Update Interval (under Expert Parameters) | The device sends every second. With a value above 0 the instance uses at most one data set per that many seconds and discards the rest. This takes load off the archive and events. With 0 every data set is used. |
| Extended Debug Information (under Expert Parameters) | Writes every received packet unfiltered to the debug window of the instance. Only switch it on for troubleshooting. |

The serial number is on the type plate of the device. It is easier to read it from the variable
**Serial Number** of an instance with an empty field: it shows the number of the device whose data came last.

## The values

Always present:

| Variable | Unit | Meaning |
|---|---|---|
| Grid Consumption (Real Power(+) total) | W, from 1000 W in kW | power currently drawn from the grid |
| Grid Feed-In (Real Power(-) total) | W, from 1000 W in kW | power currently fed into the grid |
| Grid Consumption Counter (Counter Real Power(+) total) | kWh | energy drawn from the grid, meter reading of the device |
| Grid Feed-In Counter (Counter Real Power(-) total) | kWh | energy fed into the grid, meter reading of the device |
| Network Frequency | Hz | current frequency of the power grid |
| SW-Version | | firmware of the SMA device |
| Serial Number | | device the last data came from |

Import and export are two separate variables with positive values. The balance is import minus export.

With **Show more detailed measurement channels** you also get: Reactive Power + and - (var), Counter
Reactive Power + and - (kvarh), Apparent Power + and - (VA), Counter Apparent Power + and - (kVAh) and the
Power Factor (0 to 1). For everyday use with a PV system you do not need them.

With **Show single phases** real power and the meter readings are also created per phase, plus current (A)
and voltage (V). The names start with the phase, for example "L1 Real Power +" or "L2 Voltage". The current
is named "L1 Power" to "L3 Power". With both switches on, the detail values exist per phase as well.

You may rename the variables, the module does not overwrite the name. Instances from older versions may
therefore be named differently from what is described here. Scripts should rely on the ident (see below).

## Using the values

Log the meter readings in the archive with the aggregation type "Counter", and Symcon shows daily, weekly,
monthly and yearly values. Log the power values with "Standard". Since a new value arrives every second, the
extended update interval pays off for them.

In scripts you reach the variables through their fixed idents, without entering object IDs. This is how you
get the current balance:

```php
$instance = 12345; // ID of the SMA Home Manager instance
$import   = GetValue(IPS_GetObjectIDByIdent('SUM_Real_Power_pos', $instance));
$export   = GetValue(IPS_GetObjectIDByIdent('SUM_Real_Power_neg', $instance));
$balance  = $import - $export; // positive: import, negative: surplus
```

| Ident | Variable |
|---|---|
| `SUM_Real_Power_pos`, `SUM_Real_Power_neg` | grid consumption, grid feed-in (W) |
| `SUM_Counter_Real_Power_pos`, `SUM_Counter_Real_Power_neg` | meter readings import, export (kWh) |
| `SUM_Network_Frequency` | network frequency |
| `L1_Real_Power_pos` … `L3_Real_Power_neg` | real power per phase |
| `L1_Power` … `L3_Power` | current per phase |
| `L1_Voltage` … `L3_Voltage` | voltage per phase |
| `SW_VERSION`, `SERIAL_NUMBER` | SW-Version, Serial Number |

The module has no script functions of its own.

## If no values arrive

The SMA device sends its data by multicast into the home network. If none of it arrives, check the network
first.

- Symcon and the SMA device must be on the same network. Separate VLANs, guest networks and some WiFi
  repeaters do not pass multicast. Switches with IGMP snooping can swallow it as well.
- If Symcon runs in Docker, multicast only arrives with `--network host`.
- If the Symcon computer has several network adapters, choose the address of the adapter on the network of
  the SMA device as the receiving host in the Multicast Socket.

![Multicast Socket](imgs/MulticastSocket.png)

**Extended Debug Information** shows whether packets arrive. If the debug window of the instance shows no
"RAW_IN" entries, nothing reaches the computer. If entries appear but the values do not change, the serial
number entered does not match. Clear the field, read the variable **Serial Number** and enter that number.

## Limitations

- The module only reads what the Energy Meter measures at the grid connection. It does not provide PV yield,
  battery or inverter data, and it controls neither the Home Manager nor connected devices.
- One instance represents one device. For a second device create a second instance and connect it to the
  same Multicast Socket.
- With an extended update interval each power value is a snapshot. Whatever happens between two values that
  are used, such as a short peak, is missing. The meter readings stay exact.
- If you switch detail channels or single phases off again, the variables already created remain and are no
  longer updated. Delete them by hand.
- Variable names are set in the language of the system when a variable is created. A later change of
  language or a module update does not rename existing variables.

## Terms

| Term | Meaning |
|---|---|
| Real power | The power that actually does work and is billed. It is the relevant value for import and export. |
| Reactive power | Power that oscillates between grid and devices, for example with motors. Households are not billed for it. |
| Apparent power | Real and reactive power together, i.e. what the line actually carries. |
| Power factor | Share of real power in apparent power, between 0 and 1. Close to 1 means hardly any reactive power. |
| Phase L1, L2, L3 | The three outer conductors of a three-phase connection. |
| Multicast | A network message to everyone interested on the network. This is how the SMA device sends its measurements. |

---

## Appendix for the curious

### Requirements

Symcon 8.2 or newer and an SMA Energy Meter or Sunny Home Manager 2.0 on the same network.

### Protocol

The device sends a UDP packet to the multicast address 239.12.255.254, port 9522, every second.
The module only evaluates packets with the SMA-Net protocol ID 0x6069 and reads the measurements in
tag-length-value format. SMA describes the available channels in the
[Energy Meter protocol](https://cdn.sma.de/fileadmin/content/www.developer.sma.de/docs/EMETER-Protokoll-TI-en-10.pdf).
The module sets port and multicast address of the socket itself; they cannot be changed on the socket.

### Order of the filters

First the serial number is checked, then the protocol ID, and only then the
extended update interval. Packets of another device therefore do not use up the interval.

### Debug

With **Extended Debug Information** every received packet appears as a hex string under "RAW_IN"
in the debug window, before any filter. For questions in the forum a capture of about ten seconds helps.

### Tests

The checks under `tests/` run in CI on every commit. They feed real debug captures from users into
the instance.
