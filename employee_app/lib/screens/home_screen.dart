import 'package:flutter/material.dart';
import '../services/api_service.dart';
import 'order_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({Key? key}) : super(key: key);

  @override
  _HomeScreenState createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final TextEditingController _plateController = TextEditingController();
  final ApiService _apiService = ApiService();
  bool _isLoading = false;
  Map<String, dynamic>? _searchResult;

  void _searchVehicle() async {
    if (_plateController.text.trim().isEmpty) return;
    
    setState(() {
      _isLoading = true;
      _searchResult = null;
    });

    try {
      final response = await _apiService.searchVehicle(_plateController.text.trim());
      setState(() {
        _searchResult = response;
      });
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('حدث خطأ أثناء البحث')),
      );
    }
    setState(() => _isLoading = false);
  }

  void _goToOrderScreen(String customerPhone) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => OrderScreen(
          plateNumber: _plateController.text.trim(),
          initialCustomerPhone: customerPhone,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('الرئيسية - الموظف'),
        centerTitle: true,
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          children: [
            // Search Box
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _plateController,
                    decoration: const InputDecoration(
                      labelText: 'رقم لوحة السيارة',
                      border: OutlineInputBorder(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                ElevatedButton(
                  onPressed: _isLoading ? null : _searchVehicle,
                  style: ElevatedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
                  ),
                  child: _isLoading 
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.search),
                ),
              ],
            ),
            const SizedBox(height: 24),
            
            // Search Results
            if (_searchResult != null)
              Expanded(
                child: _searchResult!['vehicle'] == null
                    ? Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(Icons.car_crash, size: 64, color: Colors.grey),
                          const SizedBox(height: 16),
                          const Text('السيارة غير مسجلة من قبل', style: TextStyle(fontSize: 18)),
                          const SizedBox(height: 16),
                          ElevatedButton.icon(
                            onPressed: () => _goToOrderScreen(''),
                            icon: const Icon(Icons.add),
                            label: const Text('إنشاء طلب جديد لهذه السيارة'),
                          )
                        ],
                      )
                    : Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('العملاء المرتبطين بالسيارة:', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                          const SizedBox(height: 8),
                          Expanded(
                            child: ListView.builder(
                              itemCount: (_searchResult!['customers'] as List).length,
                              itemBuilder: (context, index) {
                                final customer = _searchResult!['customers'][index];
                                return Card(
                                  child: ListTile(
                                    leading: const CircleAvatar(child: Icon(Icons.person)),
                                    title: Text(customer['name'] ?? 'بدون اسم'),
                                    subtitle: Text(customer['phone'] ?? ''),
                                    trailing: index == 0 
                                      ? const Chip(label: Text('أحدث عميل', style: TextStyle(fontSize: 10)), backgroundColor: Colors.greenAccent)
                                      : null,
                                    onTap: () => _goToOrderScreen(customer['phone']),
                                  ),
                                );
                              },
                            ),
                          ),
                          const SizedBox(height: 16),
                          SizedBox(
                            width: double.infinity,
                            child: OutlinedButton.icon(
                              onPressed: () => _goToOrderScreen(''),
                              icon: const Icon(Icons.person_add),
                              label: const Text('عميل آخر جلب السيارة (جديد)'),
                            ),
                          )
                        ],
                      ),
              ),
          ],
        ),
      ),
    );
  }
}
