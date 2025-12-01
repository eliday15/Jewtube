import 'dart:convert';
import 'dart:io';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter_stripe/flutter_stripe.dart';
import 'package:flutter_web_auth_2/flutter_web_auth_2.dart';
import 'package:http/http.dart' as http;
import 'package:in_app_purchase/in_app_purchase.dart';
import 'package:jewtubefirestore/core/model/courses/course.dart';
import 'package:jewtubefirestore/core/services/courses/courses_data.dart';
import 'package:url_launcher/url_launcher.dart';

class PaymentService {
  PaymentService._();
  static final PaymentService _instance = PaymentService._();
  static PaymentService get instance => _instance;

  final InAppPurchase _iap = InAppPurchase.instance;

  final String baseUrl = CoursesData.courseServerBaseUrl;
  Future<http.Response> postRequest(String endpoint, Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl$endpoint');
    try {
      final response = await http.post(
        url,
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode(body),
      );
      return response;
    } catch (e) {
      throw Exception('Error al realizar la solicitud POST: $e');
    }
  }

  final String _createPaymentIntentEndpoint = 'api/payments/createPaymentIntent';
  Future<Map<String, dynamic>> createPaymentIntent(String courseId, String amount, String currency, String description) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final body = {
      'email': email,
      'course_id': courseId,
      'amount': amount,
      'currency': currency,
      'description': description,
    };

    final response = await postRequest(_createPaymentIntentEndpoint, body);
    final data = jsonDecode(response.body);

    return data;
  }

  final String _createCheckoutSessionEndpoint = 'api/payments/createCheckoutSession';
  Future<String> createCheckoutSession(String courseId, String amount, String currency, String description) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final body = {
      'email': email,
      'course_id': courseId,
      'amount': amount,
      'currency': currency,
      'description': description,
    };

    final response = await postRequest(_createCheckoutSessionEndpoint, body);
    final data = jsonDecode(response.body);

    return data['url'];
  }

  Future<void> openStripePayment(Course course, Function(Map<String, dynamic>) onPaymentResult) async {
    if (Platform.isAndroid) {
      final Map<String, dynamic> paymentIntent = await createPaymentIntent(
          course.id.toString(), course.price.toString(), 'MXN', course.title);

      final id = paymentIntent['id'];
      final clientSecret = paymentIntent['clientSecret'];

      final SetupPaymentSheetParameters paymentSheetParameters = SetupPaymentSheetParameters(
        merchantDisplayName: "JewTube " + course.title,
        applePay: PaymentSheetApplePay(
            merchantCountryCode: 'MX',
            cartItems: [
              ApplePayCartSummaryItem.immediate(
                label: "JewTube " + course.title,
                amount: course.price.toString(),
              )
            ]
        ),
        googlePay: PaymentSheetGooglePay(
          merchantCountryCode: 'MX',
          currencyCode: "MXN",
          testEnv: true,
        ),
        paymentIntentClientSecret: clientSecret, // Replace with the actual secret
      );

      await Stripe.instance.initPaymentSheet(
          paymentSheetParameters: paymentSheetParameters);

      try {
        await Stripe.instance.presentPaymentSheet();
        // Payment completed successfully
        onPaymentResult(
            {'error': false, 'message': 'Payment successful', 'id': id});
      } catch (e) {
        final error = e as StripeException;
        // Handle payment errors
        final String message = error.error.localizedMessage ?? 'Unknown error';
        onPaymentResult({
          'error': true,
          'message': message.length > 99
              ? '${message.substring(0, 97)}...'
              : message,
          'code': error.error.code,
        });
      }
    }
    else if (Platform.isIOS) {
      final String url = await createCheckoutSession(
          course.id.toString(), course.price.toString(), 'MXN', course.title);

      try {
        final result = await FlutterWebAuth2.authenticate(
          url: url,
          callbackUrlScheme: "jewtube",
        );

        final uri = Uri.parse(result);
        final sessionId = uri.queryParameters['session_id'];
        if (sessionId == null) {
          return;
        }

        onPaymentResult({'error': false, 'message': 'Payment successful', 'id': sessionId});
      } catch (e) {
        onPaymentResult({'error': true, 'message': 'Payment cancelled'});
      }
    }
  }

  final String _verifyPaymentEndpoint = 'api/payments/verifyPayment';
  Future<Map<String, dynamic>> verifyPayment(String id, String courseId) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await postRequest(_verifyPaymentEndpoint, {'email': email, 'id': id, 'courseId': courseId});
    return jsonDecode(response.body);
  }

  final String _verifyCheckoutSessionPaymentEndpoint = 'api/payments/verifyCheckoutSessionPayment';
  Future<Map<String, dynamic>> verifyCheckoutSessionPayment(String sessionId, String courseId) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await postRequest(_verifyCheckoutSessionPaymentEndpoint, {'email': email, 'sessionId': sessionId, 'courseId': courseId});
    return jsonDecode(response.body);
  }

  final String _verifyFreePaymentEndpoint = 'api/payments/verifyFreePayment';
  Future<Map<String, dynamic>> verifyFreePayment(String courseId) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await postRequest(_verifyFreePaymentEndpoint, {'email': email, 'courseId': courseId});
    return jsonDecode(response.body);
  }

  Future<void> openIAPPayment(List<String> productsId, Function(Map<String, dynamic>) onPaymentResult) async {
    final bool available = await _iap.isAvailable();
    if (!available) {
      onPaymentResult({'success': false, 'message': 'In-App Purchases not available.'});
      return;
    }

    final Set<String> _productIds = Set<String>.from(productsId);
    final ProductDetailsResponse response = await _iap.queryProductDetails(_productIds);

    if (response.error != null) {
      onPaymentResult({'success': false, 'message': response.error!.message});
      return;
    }

    if (response.productDetails.isEmpty) {
      onPaymentResult({'success': false, 'message': 'Product not found. ' + response.notFoundIDs.join(', ')});
      return;
    }

    final ProductDetails product = response.productDetails.first;

    final PurchaseParam purchaseParam = PurchaseParam(productDetails: product);
    await _iap.buyConsumable(purchaseParam: purchaseParam);

    // Escuchar los resultados de la compra
    InAppPurchase.instance.purchaseStream.listen((List<PurchaseDetails> purchases) {
      for (PurchaseDetails purchase in purchases) {
        if (purchase.status == PurchaseStatus.purchased) {
          onPaymentResult({'success': true, 'message': 'Payment successful', 'purchase': purchase});
        } else if (purchase.status == PurchaseStatus.error) {
          onPaymentResult({'success': false, 'message': 'Payment failed', 'message': purchase.error!.message});
        }
      }
    });
  }
}