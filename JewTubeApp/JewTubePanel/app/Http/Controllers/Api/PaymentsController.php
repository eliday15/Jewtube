<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use App\Services\Api\CourseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\Charge;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\PaymentIntent;
use Stripe\PaymentMethod;
use Stripe\Stripe;

class PaymentsController extends Controller
{

    protected $courseService;
    public function __construct(CourseService $courseService)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $this->courseService = $courseService;
    }

    /*
    Create a payment intent
    */
    public function createPaymentIntent(Request $request)
    {
        try {
            // Validar la entrada
            $data = $request->validate([
                'email' => 'required|string|email',
                'course_id' => 'required|string',
                'amount' => 'required|numeric',
                'currency' => 'required|string',
                'description' => 'required|string',
            ]);

            $intent = PaymentIntent::create([
                'amount' => $data['amount'] * 100, // Convertir a centavos
                'currency' => $data['currency'],
                'description' => $data['description'],
            ]);

            return response()->json(['error' => true, 'id' => $intent->id, 'clientSecret' => $intent->client_secret]);
        } catch (\Exception $e) {
            error_log("Error: " . $e->getMessage());
            return response()->json(['error' => false], 400);
        }
    }

    /*
    Create checkout session
    */
    public function createCheckoutSession(Request $request)
    {
        try {
            // Validar la entrada
            $data = $request->validate([
                'email' => 'required|string|email',
                'course_id' => 'required|string',
                'amount' => 'required|numeric',
                'currency' => 'required|string',
                'description' => 'required|string',
            ]);

            // Get stripe customer id
            $user = NormalUser::where('email', $data['email'])->first();
            if (!$user) {
                return response()->json(['error' => true, 'message' => 'User not found'], 200);
            }

            $stripeId = $user->stripe_id;
            if (!$stripeId) {
                $customer = Customer::create([
                    'email' => $user->email,
                    'name' => $user->name,
                ]);
                $stripeId = $customer->id;
                $user->stripe_id = $stripeId;
                $user->save();
            }

            $course = $this->courseService->getCourseWithoutEpisodes($data['course_id']);
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => $data['currency'],
                            'product_data' => [
                                'name' => "Curso: " . $course->title,
                            ],
                            'unit_amount' => $data['amount'] * 100, // Convertir a centavos
                        ],
                        'quantity' => 1,
                    ],
                ],
                'mode' => 'payment',
                'customer' => $stripeId,
                'success_url' => route('web.paySuccess') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('web.payCancel') . '?session_id={CHECKOUT_SESSION_ID}',
            ]);

            return response()->json(['error' => false, 'url' => $session->url]);
        } catch (\Exception $e) {
            error_log("Error: " . $e->getMessage());
            return response()->json(['error' => false], 400);
        }
    }

    /*
    Verify payment with stripe token
    */
    public function verifyPayment(Request $request)
    {
        try {
            // Validar la entrada
            $data = $request->validate([
                'email' => 'required|string|email',
                'id' => 'required|string',
                'courseId' => 'required|string',
            ]);

            // Verificar el pago
            $paymentIntent = PaymentIntent::retrieve($data['id']);

            if ($paymentIntent->status == 'succeeded') {
                // Asociar el curso al usuario
                $user = NormalUser::where('email', $data['email'])->first();
                if (!$user) {
                    return response()->json(['error' => true, 'message' => 'User not found'], 200);
                }
                if (!$user->courses->contains($data['courseId'])) {
                    $user->courses()->attach($data['courseId'], ['purchase_date' => now()]);
                }

                return response()->json(['error' => false, 'message' => 'Payment successful'], 200);
            } else {
                return response()->json(['error' => true, 'message' => 'Payment failed'], 200);
            }
        } catch (\Exception $e) {
            error_log("Error: " . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 200);
        }
    }

    /*
    Verify checkout session payment
    */
    public function verifyCheckoutSessionPayment(Request $request)
    {
        try {
            // Validar la entrada
            $data = $request->validate([
                'email' => 'required|string|email',
                'courseId' => 'required|string',
                'sessionId' => 'required|string',
            ]);

            // Verificar el pago
            $session = Session::retrieve($data['sessionId']);
            if ($session->payment_status == 'paid') {
                // Asociar el curso al usuario
                $user = NormalUser::where('email', $data['email'])->first();
                if (!$user) {
                    return response()->json(['error' => true, 'message' => 'User not found'], 200);
                }
                if (!$user->courses->contains($data['courseId'])) {
                    $user->courses()->attach($data['courseId'], ['purchase_date' => now()]);
                }

                return response()->json(['error' => false, 'message' => 'Payment successful'], 200);
            } else {
                return response()->json(['error' => true, 'message' => 'Payment failed'], 200);
            }
        } catch (\Exception $e) {
            error_log("Error: " . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 200);
        }
    }

    /*
    Verify free payments (for free courses)
    */
    public function verifyFreePayment(Request $request)
    {
        try {
            // Validar la entrada
            $data = $request->validate([
                'email' => 'required|string|email',
                'courseId' => 'required|string',
            ]);

            // Asociar el curso al usuario
            $user = NormalUser::where('email', $data['email'])->first();
            if (!$user) {
                return response()->json(['error' => true, 'message' => 'User not found'], 200);
            }

            // Verify that the course is free
            $course = $this->courseService->getCourseWithEpisodes($data['courseId']);
            if (!$course->price != 0) {
                return response()->json(['error' => true, 'message' => 'This course is not free'], 200);
            }
            if (!$user->courses->contains($data['courseId'])) {
                $user->courses()->attach($data['courseId'], ['purchase_date' => now()]);
            }

            return response()->json(['error' => false, 'message' => 'Payment successful'], 200);
        } catch (\Exception $e) {
            error_log("Error: " . $e->getMessage());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 200);
        }
    }
}
