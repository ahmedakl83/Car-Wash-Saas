import 'package:flutter/material.dart';
import '../services/api_service.dart';

class OrderScreen extends StatefulWidget {
  final String plateNumber;
  final String initialCustomerPhone;

  const OrderScreen({
    Key? key,
    required this.plateNumber,
    required this.initialCustomerPhone,
  }) : super(key: key);

  @override
  _OrderScreenState createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  final TextEditingController _phoneController = TextEditingController();
  final TextEditingController _notesController = TextEditingController();
  final ApiService _apiService = ApiService();
  bool _isLoading = false;

  // Hardcoded for now. In a real app, fetch these from /api/employee/services (not implemented yet, but available in manager)
  final List<Map<String, dynamic>> _availableServices = [
    {'id': 1, 'name': 'غسيل خارجي', 'price': 30},
    {'id': 2, 'name': 'غسيل داخلي وخارجي', 'price': 50},
    {'id': 3, 'name': 'غسيل VIP', 'price': 100},
  ];
  
  final List<int> _selectedServiceIds = [];

  @override
  void initState() {
    super.initState();
    _phoneController.text = widget.initialCustomerPhone;
  }

  void _submitOrder() async {
    if (_phoneController.text.trim().isEmpty || _selectedServiceIds.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('الرجاء إدخال رقم هاتف العميل واختيار خدمة واحدة على الأقل')),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final response = await _apiService.createOrder({
        'plate_number': widget.plateNumber,
        'customer_phone': _phoneController.text.trim(),
        'service_ids': _selectedServiceIds,
        'notes': _notesController.text.trim(),
        // 'photos_before': [] // This would be populated using image_picker
      });

      if (response.containsKey('order')) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تم إنشاء الطلب بنجاح!'), backgroundColor: Colors.green),
        );
        Navigator.of(context).pop(); // Go back to Home
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(response['message'] ?? 'فشل إنشاء الطلب')),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('حدث خطأ أثناء إرسال الطلب')),
      );
    }

    setState(() => _isLoading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('إنشاء طلب غسيل')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('السيارة: ${widget.plateNumber}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
            const SizedBox(height: 16),
            
            TextField(
              controller: _phoneController,
              decoration: const InputDecoration(
                labelText: 'رقم هاتف العميل',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.phone),
              ),
              keyboardType: TextInputType.phone,
            ),
            const SizedBox(height: 24),
            
            const Text('الخدمات:', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            ..._availableServices.map((service) {
              final isSelected = _selectedServiceIds.contains(service['id']);
              return CheckboxListTile(
                title: Text(service['name']),
                subtitle: Text('${service['price']} ريال'),
                value: isSelected,
                onChanged: (bool? value) {
                  setState(() {
                    if (value == true) {
                      _selectedServiceIds.add(service['id']);
                    } else {
                      _selectedServiceIds.remove(service['id']);
                    }
                  });
                },
              );
            }).toList(),
            
            const SizedBox(height: 24),
            const Text('ملاحظات:', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            const SizedBox(height: 8),
            TextField(
              controller: _notesController,
              decoration: const InputDecoration(
                hintText: 'خدوش، متعلقات شخصية بالداخل...',
                border: OutlineInputBorder(),
              ),
              maxLines: 3,
            ),
            
            const SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: () {
                // Implement ImagePicker here
                ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('سيتم تشغيل الكاميرا هنا')));
              },
              icon: const Icon(Icons.camera_alt),
              label: const Text('التقاط صور قبل الغسيل'),
            ),

            const SizedBox(height: 32),
            _isLoading 
              ? const Center(child: CircularProgressIndicator())
              : ElevatedButton(
                  onPressed: _submitOrder,
                  style: ElevatedButton.styleFrom(
                    minimumSize: const Size(double.infinity, 50),
                  ),
                  child: const Text('اعتماد الطلب', style: TextStyle(fontSize: 18)),
                ),
          ],
        ),
      ),
    );
  }
}
