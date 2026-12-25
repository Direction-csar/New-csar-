/// Ticket de retrait du kit d'aide d'un demandeur (émis par le DTL).
/// Correspond au payload de GET /api/warehouse/v1/aid-tickets.
class AidTicketItem {
  final String label;
  final double quantity;
  final String unit;

  AidTicketItem({required this.label, required this.quantity, required this.unit});

  factory AidTicketItem.fromJson(Map<String, dynamic> json) {
    return AidTicketItem(
      label: json['label']?.toString() ?? '',
      quantity: (json['quantity'] as num?)?.toDouble() ?? 0,
      unit: json['unit']?.toString() ?? '',
    );
  }
}

class AidTicket {
  final int id;
  final String ticketCode;
  final String status; // issued | collected | cancelled
  final bool ready;
  final String? readyAt;
  final String? beneficiary;
  final String? trackingCode;
  final String? pickupLocation;
  final String? pickupDate;
  final String? pickupInstructions;
  final List<AidTicketItem> items;
  final String? collectedAt;

  AidTicket({
    required this.id,
    required this.ticketCode,
    required this.status,
    required this.ready,
    this.readyAt,
    this.beneficiary,
    this.trackingCode,
    this.pickupLocation,
    this.pickupDate,
    this.pickupInstructions,
    this.items = const [],
    this.collectedAt,
  });

  factory AidTicket.fromJson(Map<String, dynamic> json) {
    return AidTicket(
      id: json['id'],
      ticketCode: json['ticket_code']?.toString() ?? '',
      status: json['status']?.toString() ?? 'issued',
      ready: json['ready'] == true,
      readyAt: json['ready_at']?.toString(),
      beneficiary: json['beneficiary']?.toString(),
      trackingCode: json['tracking_code']?.toString(),
      pickupLocation: json['pickup_location']?.toString(),
      pickupDate: json['pickup_date']?.toString(),
      pickupInstructions: json['pickup_instructions']?.toString(),
      items: ((json['items'] as List?) ?? [])
          .map((e) => AidTicketItem.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      collectedAt: json['collected_at']?.toString(),
    );
  }

  bool get isCollected => status == 'collected';
  bool get isPending => status == 'issued';

  String get statusLabel => switch (status) {
        'collected' => 'Remis',
        'cancelled' => 'Annulé',
        _ => ready ? 'Prêt à remettre' : 'À préparer',
      };

  String get itemsSummary =>
      items.map((i) => '${i.label} ×${_fmtQty(i.quantity)} ${i.unit}').join(', ');

  static String _fmtQty(double q) {
    return q == q.roundToDouble() ? q.toInt().toString() : q.toStringAsFixed(2);
  }
}
