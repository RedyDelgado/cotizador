List<String> _strings(dynamic v) => (v as List? ?? const []).map((e) => e.toString()).toList();

DateTime? _date(dynamic v) => v == null || v == '' ? null : DateTime.tryParse(v.toString())?.toLocal();

class Preferences {
  bool purchasesEnabled;
  List<String> keywords;
  List<String> regions;
  List<String> entities;
  bool jobsEnabled;
  List<String> jobKeywords;
  List<String> jobRegions;
  int? minSalary;

  Preferences({
    required this.purchasesEnabled,
    required this.keywords,
    required this.regions,
    required this.entities,
    required this.jobsEnabled,
    required this.jobKeywords,
    required this.jobRegions,
    required this.minSalary,
  });

  factory Preferences.fromJson(Map<String, dynamic> j) {
    final p = j['purchases'] as Map<String, dynamic>;
    final e = j['jobs'] as Map<String, dynamic>;
    return Preferences(
      purchasesEnabled: p['enabled'] == true,
      keywords: _strings(p['keywords']),
      regions: _strings(p['regions']),
      entities: _strings(p['entities']),
      jobsEnabled: e['enabled'] == true,
      jobKeywords: _strings(e['keywords']),
      jobRegions: _strings(e['regions']),
      minSalary: (e['min_salary'] as num?)?.toInt(),
    );
  }

  Map<String, dynamic> toJson() => {
        'purchases': {'enabled': purchasesEnabled, 'keywords': keywords, 'regions': regions, 'entities': entities},
        'jobs': {'enabled': jobsEnabled, 'keywords': jobKeywords, 'regions': jobRegions, 'min_salary': minSalary},
      };

  Preferences copy() => Preferences.fromJson(toJson());
}

class Account {
  final String name;
  final List<String> emails;
  final DateTime? paidUntil;
  final int? daysLeft;
  final String status; // ok, expiring, expired, none, paused
  final bool active;
  final num price;
  final int daysPerPayment;
  final String currency;
  final bool telegramLinked;
  final Preferences preferences;

  Account.fromJson(Map<String, dynamic> j)
      : name = j['name'] ?? '',
        emails = _strings(j['emails']),
        paidUntil = _date(j['paid_until']),
        daysLeft = (j['days_left'] as num?)?.toInt(),
        status = j['status'] ?? 'none',
        active = j['active'] == true,
        price = j['price'] ?? 0,
        daysPerPayment = (j['days_per_payment'] as num?)?.toInt() ?? 0,
        currency = j['currency'] ?? 'S/',
        telegramLinked = j['telegram_linked'] == true,
        preferences = Preferences.fromJson(j['preferences'] as Map<String, dynamic>);
}

class FeedItem {
  final String id;
  final String group;
  final String source;
  final String type;
  final String title;
  final String entity;
  final String place;
  final String? url;
  final String? bases;
  final String code;
  final num? amount;
  final String salary;
  final String detail;
  final DateTime? closes;
  final DateTime? opens;
  final DateTime? published;
  final bool open;
  final bool isNew;

  FeedItem.fromJson(Map<String, dynamic> j)
      : id = j['id']?.toString() ?? '',
        group = j['grupo']?.toString() ?? '',
        source = j['fuente']?.toString() ?? '',
        type = j['tipo']?.toString() ?? '',
        title = j['titulo']?.toString() ?? '',
        entity = j['entidad']?.toString() ?? '',
        place = j['lugar']?.toString() ?? '',
        url = j['url']?.toString(),
        bases = j['bases']?.toString(),
        code = j['codigo']?.toString() ?? '',
        amount = j['monto'] is num ? j['monto'] as num : null,
        salary = j['sueldo']?.toString() ?? '',
        detail = j['detalle']?.toString() ?? '',
        closes = _date(j['cierre']),
        opens = _date(j['inicio']),
        published = _date(j['publicado']),
        open = j['abierta'] != false,
        isNew = j['nuevo'] == true;

  /// Cierra en 2 días o menos.
  bool get closingSoon {
    final c = closes;
    return c != null && open && c.isAfter(DateTime.now()) && c.difference(DateTime.now()).inHours <= 48;
  }
}

class Feed {
  final DateTime? generatedAt;
  final List<FeedItem> purchases;
  final List<FeedItem> jobs;
  final bool pending;

  Feed.fromJson(Map<String, dynamic> j)
      : generatedAt = _date(j['generated_at']),
        purchases = (j['purchases'] as List? ?? const []).map((e) => FeedItem.fromJson(e as Map<String, dynamic>)).toList(),
        jobs = (j['jobs'] as List? ?? const []).map((e) => FeedItem.fromJson(e as Map<String, dynamic>)).toList(),
        pending = j['pending'] == true;

  int get newCount => purchases.where((i) => i.isNew).length + jobs.where((i) => i.isNew).length;
}

class Region {
  final String name;
  final List<String> provinces;
  Region.fromJson(Map<String, dynamic> j)
      : name = j['name'] ?? '',
        provinces = _strings(j['provinces']);
}
