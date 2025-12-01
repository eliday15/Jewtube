import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/services/courses/payment_service.dart';

class JewTubeCoinsScreen extends StatefulWidget {
  const JewTubeCoinsScreen({Key? key}) : super(key: key);

  @override
  _JewTubeCoinsScreenState createState() => _JewTubeCoinsScreenState();
}

class _JewTubeCoinsScreenState extends State<JewTubeCoinsScreen> {
  final List<Map<String, String>> coinPackages = [
    {"title": "5 JewTube Coins", "price": "\$4.99", "image": "assets/coins.png", "productId": "com.ech.jewtubecoins.5"},
    {"title": "15 JewTube Coins", "price": "\$9.99", "image": "assets/coins.png", "productId": "com.ech.jewtubecoins.15"},
    {"title": "25 JewTube Coins", "price": "\$14.99", "image": "assets/coins.png", "productId": "com.ech.jewtubecoins.25"},
    {"title": "50 JewTube Coins", "price": "\$24.99", "image": "assets/coins.png", "productId": "com.ech.jewtubecoins.50"},
    {"title": "100 JewTube Coins", "price": "\$49.99", "image": "assets/coins.png", "productId": "com.ech.jewtubecoins.100"},
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('JewTube Coins'),
        centerTitle: true,
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: ListView.builder(
          itemCount: coinPackages.length,
          itemBuilder: (context, index) {
            final package = coinPackages[index];
            return Card(
              elevation: 5,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
              margin: EdgeInsets.symmetric(vertical: 10),
              child: ListTile(
                leading: Image.asset(
                  package["image"]!,
                  width: 50,
                  height: 50,
                ),
                title: Text(
                  package["title"]!,
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
                subtitle: Text(
                  package["price"]!,
                  style: TextStyle(fontSize: 16, color: Colors.green),
                ),
                trailing: ElevatedButton(
                  onPressed: () async {
                    final productId = package["productId"];

                    // Open IAP
                    await PaymentService.instance.openIAPPayment([productId!], (result) {
                      print("HOLA " + result.toString());
                    });
                  },
                  child: Text(
                    "Buy",
                    style: TextStyle(color: Colors.white),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.green,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}