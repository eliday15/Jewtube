# Report 422 Error - Visual Flow Diagram

## Current Error Flow (What's Happening Now)

```
┌─────────────────────────────────────────────────────────────────┐
│                     USER INTERACTION                             │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  report_video_dialog.dart (Line 145)                            │
│  ────────────────────────────────────                           │
│  final result = await reportRepository.submitReport(            │
│    reportableType: 'video',                                     │
│    reportableId: widget.video.id,  // Firebase UUID             │
│    reason: 'Spam or misleading',                                │
│  )                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_report_repository.dart (Line 23)                           │
│  ────────────────────────────────────                           │
│  POST /reports                                                   │
│  {                                                               │
│    "reportable_type": "video",      ❌ WRONG FIELD NAME         │
│    "reportable_id": "5b3d6def...",  ❌ WRONG FIELD NAME         │
│    "reason": "Spam or misleading"                               │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_service.dart (Line 43)                                     │
│  ────────────────────────────────────                           │
│  📤 REQUEST[POST] => /api/v1/reports                            │
│  Authorization: Bearer <firebase-token>                         │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    NETWORK REQUEST                               │
│  ═══════════════════════════════════════════════════════════    │
│  POST https://mercadoprotest.bluemango.com.mx/api/v1/reports    │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  Laravel ReportController (Line 21)                             │
│  ────────────────────────────────────                           │
│  $request->validate([                                           │
│    'report_type' => 'required',     ❌ MISSING!                 │
│    'video_id' => 'required',        ❌ MISSING!                 │
│    'reason' => 'required',                                      │
│  ])                                                              │
│                                                                  │
│  🚨 VALIDATION FAILS IMMEDIATELY                                │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  Laravel Validation Response                                    │
│  ────────────────────────────────────                           │
│  HTTP 422 Unprocessable Entity                                  │
│  {                                                               │
│    "message": "The report type field is required.",             │
│    "errors": {                                                  │
│      "report_type": ["The report type field is required."],    │
│      "video_id": ["The video id field is required."]           │
│    }                                                             │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_service.dart (Line 58)                                     │
│  ────────────────────────────────────                           │
│  ❌ ERROR[422] => /api/v1/reports                               │
│                                                                  │
│  Interceptor: handler.next(error)  ✅ Passes through            │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_report_repository.dart (Line 38)                           │
│  ────────────────────────────────────                           │
│  } on DioException catch (e) {                                  │
│    if (e.response?.statusCode == 422) {  ✅ CAUGHT              │
│      final message = e.response?.data['message'];  ✅ EXTRACTED │
│                                                                  │
│      return {                                                   │
│        'success': false,                                        │
│        'error': message,  // "The report type field..."         │
│      };                                                          │
│    }                                                             │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  report_video_dialog.dart (Line 163)                            │
│  ────────────────────────────────────                           │
│  } else {  // result['success'] == false  ✅ DETECTED           │
│    setState(() {                                                │
│      _errorMessage = result['error'];  ✅ SET                   │
│      _isSubmitting = false;                                     │
│    });                                                           │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  report_video_dialog.dart (Line 111)                            │
│  ────────────────────────────────────                           │
│  if (_errorMessage != null)  ✅ DISPLAYED                       │
│    Text(                                                         │
│      _errorMessage!,                                            │
│      style: TextStyle(color: Colors.red),                       │
│    )                                                             │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                     USER SEES ERROR                              │
│  ═══════════════════════════════════════════════════════════    │
│  ❌ "The report type field is required."                        │
│                                                                  │
│  (This IS being displayed, but it's the WRONG message)          │
└─────────────────────────────────────────────────────────────────┘
```

---

## Expected Success Flow (After Fixes)

```
┌─────────────────────────────────────────────────────────────────┐
│                     USER INTERACTION                             │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  report_video_dialog.dart (Line 145)                            │
│  ────────────────────────────────────                           │
│  final result = await reportRepository.submitReport(            │
│    reportableType: 'video',                                     │
│    reportableId: widget.video.id,  // Firebase UUID             │
│    reason: 'Spam or misleading',                                │
│  )                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_report_repository.dart (Line 23) [FIXED]                  │
│  ────────────────────────────────────                           │
│  POST /reports                                                   │
│  {                                                               │
│    "report_type": "video",                ✅ FIXED              │
│    "video_firebase_id": "5b3d6def...",   ✅ FIXED              │
│    "reason": "Spam or misleading"                               │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  Laravel ReportController (Line 21) [FIXED]                    │
│  ────────────────────────────────────                           │
│  $request->validate([                                           │
│    'report_type' => 'required',           ✅ PRESENT            │
│    'video_firebase_id' => 'required|      ✅ PRESENT            │
│      exists:platform_videos,firebase_id', ✅ VALID              │
│  ])                                                              │
│                                                                  │
│  // Lookup MySQL ID                                             │
│  $videoId = PlatformVideo::where(                               │
│    'firebase_id', $request->video_firebase_id                   │
│  )->value('id');  // Get MySQL ID                               │
│                                                                  │
│  // Check for duplicate                                         │
│  $existing = PlatformReport::where(...)                         │
│                                                                  │
│  if ($existing) {                                               │
│    return 429 "Already reported"  ⚠️ DUPLICATE                 │
│  }                                                               │
│                                                                  │
│  // Create report                                               │
│  $report = PlatformReport::create([...]);                       │
│                                                                  │
│  ✅ VALIDATION PASSES                                           │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  Laravel Success Response                                       │
│  ────────────────────────────────────                           │
│  HTTP 201 Created                                               │
│  {                                                               │
│    "success": true,                                             │
│    "message": "Report submitted successfully. Our team will...",│
│    "data": {                                                    │
│      "report_id": 123,                                          │
│      "firebase_id": "uuid",                                     │
│      "status": "pending"                                        │
│    }                                                             │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  api_report_repository.dart (Line 33)                           │
│  ────────────────────────────────────────                       │
│  return {                                                       │
│    'success': true,  ✅ SUCCESS                                 │
│    'data': response.data['data'],                               │
│    'message': response.data['message'],                         │
│  };                                                              │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│  report_video_dialog.dart (Line 152)                            │
│  ────────────────────────────────────                           │
│  if (result['success'] == true) {  ✅ DETECTED                  │
│    ScaffoldMessenger.of(context).showSnackBar(                  │
│      SnackBar(                                                  │
│        content: Text(result['message']),                        │
│        backgroundColor: Colors.green,                           │
│      ),                                                          │
│    );                                                            │
│    Navigator.pop(context);  // Close dialog                     │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                     USER SEES SUCCESS                            │
│  ═══════════════════════════════════════════════════════════    │
│  ✅ Green SnackBar:                                             │
│  "Report submitted successfully. Our team will review..."       │
│                                                                  │
│  ✅ Dialog closes                                               │
│  ✅ User returns to video                                       │
└─────────────────────────────────────────────────────────────────┘
```

---

## Side-by-Side Comparison

### Current (Wrong Field Names) vs Fixed (Correct Field Names)

```
┌──────────────────────────────┬──────────────────────────────┐
│      CURRENT (BROKEN)        │        FIXED (WORKING)       │
├──────────────────────────────┼──────────────────────────────┤
│ Flutter sends:               │ Flutter sends:               │
│ {                            │ {                            │
│   "reportable_type": "video" │   "report_type": "video"     │
│   "reportable_id": "uuid"    │   "video_firebase_id": "uuid"│
│ }                            │ }                            │
├──────────────────────────────┼──────────────────────────────┤
│ Laravel expects:             │ Laravel expects:             │
│ {                            │ {                            │
│   "report_type": "video"     │   "report_type": "video"     │
│   "video_id": 123            │   "video_firebase_id": "uuid"│
│ }                            │ }                            │
├──────────────────────────────┼──────────────────────────────┤
│ Result:                      │ Result:                      │
│ ❌ 422 Validation Error      │ ✅ 201 Success               │
│ "field is required"          │ "Report submitted"           │
└──────────────────────────────┴──────────────────────────────┘
```

---

## Error Handling Verification

```
┌─────────────────────────────────────────────────────────────────┐
│  COMPONENT: api_service.dart (Global Interceptor)              │
│  ─────────────────────────────────────────────────────────────  │
│  Question: Does it interfere with 422 errors?                  │
│  Answer: NO ✅                                                  │
│                                                                  │
│  onError: (error, handler) async {                             │
│    if (error.response?.statusCode == 401) {                    │
│      // Only handles 401 errors                                │
│      return handler.resolve(response);                         │
│    }                                                             │
│    return handler.next(error);  // 422 passes through          │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│  COMPONENT: api_report_repository.dart (Error Handling)        │
│  ─────────────────────────────────────────────────────────────  │
│  Question: Does it catch 422 correctly?                        │
│  Answer: YES ✅                                                 │
│                                                                  │
│  } on DioException catch (e) {                                 │
│    if (e.response?.statusCode == 422) {  ✅                    │
│      final message = e.response?.data['message'];  ✅          │
│      return {'success': false, 'error': message};  ✅          │
│    }                                                             │
│  }                                                               │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│  COMPONENT: report_video_dialog.dart (UI Display)              │
│  ─────────────────────────────────────────────────────────────  │
│  Question: Does it display the error?                          │
│  Answer: YES ✅                                                 │
│                                                                  │
│  if (result['success'] == false) {  ✅                         │
│    setState(() {                                                │
│      _errorMessage = result['error'];  ✅                      │
│    });                                                           │
│  }                                                               │
│                                                                  │
│  if (_errorMessage != null)  ✅                                │
│    Text(_errorMessage!,                                        │
│         style: TextStyle(color: Colors.red))                   │
└─────────────────────────────────────────────────────────────────┘
```

---

## Conclusion

```
╔═══════════════════════════════════════════════════════════════╗
║                    ERROR HANDLING: WORKING ✅                 ║
║                    API CONTRACT: BROKEN ❌                    ║
╚═══════════════════════════════════════════════════════════════╝

The 422 error IS being caught and displayed correctly.

The problem is the REQUEST is malformed, causing Laravel to
return a validation error instead of processing the report.

FIX: Update field names in Flutter + Update validation in Laravel
TIME: 20 minutes
FILES: 2 files, ~33 lines
```
