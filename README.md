# POReturn Module for Dolibarr

## Description
Purchase Order Return Management module for Dolibarr V21+. 

This module allows you to:
- Create return requests directly from Purchase Orders
- Track returned items with quantities and reasons
- Manage return statuses (Draft, Validated, Processing, Resolved)
- Handle different resolution types (Repair, Credit, Replacement)
- Integrate with Dolibarr's document handling and events
- Display POReturns as Related Objects on Purchase Orders

## Installation

1. Copy the `poreturn` folder to your Dolibarr's `/custom/` directory
2. Go to **Home → Setup → Modules**
3. Find **POReturn** module and click **Enable**
4. Configure the module in **Setup → Modules → POReturn**

## Features

- ✅ **Purchase Order Integration**: Create returns directly from PO tabs
- ✅ **Document Management**: File attachments and document generation
- ✅ **Events Integration**: Automatic event logging for all actions
- ✅ **Validation System**: Automatic reference generation (POR2508-0001 format)
- ✅ **Dropdown Fields**: Professional select fields for reasons and resolutions
- ✅ **Multi-language**: German (de_DE) and English (en_US) support
- ✅ **Related Objects**: POReturns appear in Purchase Order Related Objects

## Technical Details

- **Database**: `llx_poreturn` table with all necessary fields
- **Hooks**: Integration with Purchase Order cards and Related Objects
- **Templates**: Custom linked object template for display
- **Numbering**: Standard Dolibarr numbering module integration

## Requirements

- Dolibarr V21.0.0 or higher
- PHP 8.1 or higher
- MySQL/MariaDB database

## Version

- **Version**: 1.0.0
- **Author**: Kim Wittkowski
- **License**: GPL v3+

## Support

This module was developed as part of a Dolibarr V21 custom module development project.
