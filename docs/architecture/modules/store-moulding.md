# Store Moulding

The module is available under `/store-moulding` with the existing Store access
middleware. It uses dedicated receipts, packages, movement documents, and
movement lines. The shared Material List is a read-only catalog for the module.
Its SAP import adds Item Group and upserts by Item No. Existing material IDs,
visibility flags and entries absent from the spreadsheet are preserved.

## Receiving

Record the supplier, delivery note, arrival date, and the SAP PO per package.
A draft has no available balance. Confirm the physical quantities to receive
usable goods, recording any discrepancy. Each received unit or package gets a
stable QR identifier. Its 50 × 30 mm label prints the initial quantity.
Reprinting never changes stock. Quantities are stored as thousandths of the
purchasing UoM.

## Outgoing and returns

The SAP GRPO number is recorded on the confirmed receipt. It is required
before any package on that receipt can be issued. Each outgoing document can
contain multiple package labels. A transaction locks the package rows in ID
order, checks the receipt and quantities, then records and deducts the entire
document. A validation failure rolls back the entire document. Full-unit
labels only support whole-unit movements. Good stock can be returned against
an original outgoing line, up to its cumulative issued quantity, to the
package location. The application records SAP PO and GRPO references manually.
