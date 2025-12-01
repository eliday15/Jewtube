# SubscribeWidget - State Diagram & Flow Analysis

## State Machine Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                     INITIAL STATE                            │
│  isLoading: false                                            │
│  Button: ENABLED (onPressed = onSubscribeTap)               │
│  Content: TEXT ("Subscribe" or "Subscribed")                │
│  Color: Theme-aware (dark/light)                            │
└─────────────────────────────────────────────────────────────┘
              ↓
        User taps button
              ↓
┌─────────────────────────────────────────────────────────────┐
│                    LOADING STATE                             │
│  isLoading: true (Line 92)                                  │
│  Button: DISABLED (onPressed = null) (Line 53)              │
│  Content: SPINNER (CircularProgressIndicator) (Line 68)     │
│  Color: Same theme colors, spinner rotates                  │
│  API: toggleSubscription() called (Line 97)                 │
└─────────────────────────────────────────────────────────────┘
              ↓
        (Awaiting API response)
              ↓
         ┌────┴────┐
         ↓         ↓
    SUCCESS      ERROR
     Branch      Branch
         ↓         ↓
┌──────────────┐  ┌──────────────────────┐
│  SUCCESS     │  │  ERROR HANDLER       │
│  PATH        │  │  (Line 110-121)      │
└──────────────┘  └──────────────────────┘
         ↓         ↓
    Line 100      catch(e)
    toggleList()  setState(isLoading=false)
         ↓         ↓
    Line 104      showToast()
    callback()    print error
         ↓         ↓
    Line 108   ┌───┴────────────┐
    setState() │  Return to     │
    isLoading  │  INITIAL STATE │
    = false    └────────────────┘
         ↓
┌─────────────────────────────────────────────────────────────┐
│                 FINAL STATE (SUCCESS)                        │
│  isLoading: false (Line 108)                                │
│  Button: ENABLED (onPressed = onSubscribeTap)               │
│  Content: TEXT ("Subscribed" or "Subscribe" - toggled)      │
│  subscriptionstatus: UPDATED (Line 100)                     │
│  Callback: Parent notified with subscriber count (Line 104) │
└─────────────────────────────────────────────────────────────┘
```

---

## Detailed Flow Sequence

### Flow 1: User Not Signed In
```
User taps button
    ↓
Line 90: Check AppData.isSignedIn
    ↓
FALSE (Line 122-134)
    ↓
Show LoginAlertDialog
    ↓
User clicks login
    ↓
Navigate to LoginRoute
    ↓
User signs in
    ↓
[Return to normal flow]
```

### Flow 2: User Signed In - Success Path
```
1. User taps button
   └─→ onSubscribeTap() called

2. Line 90: Check AppData.isSignedIn
   └─→ TRUE

3. Line 91-93: Start loading
   └─→ setState(() { isLoading = true; })
   └─→ Button disabled, Spinner shown

4. Line 97: API call
   └─→ await _channelRepository.toggleSubscription(widget.channelID)
   └─→ Awaiting response...

5. Line 100: Success
   └─→ appUser.toggleSubscribedList(widget.channelID)
   └─→ Local subscription status updated

6. Line 103-105: Callback (if exists)
   └─→ onSubscriberCountChanged!(response.subscriberCount)
   └─→ Parent widget updated with new count

7. Line 107-109: Stop loading
   └─→ setState(() { isLoading = false; })
   └─→ Button enabled, Text shown

RESULT: Successful subscription toggle
```

### Flow 3: User Signed In - Error Path
```
1. User taps button
   └─→ onSubscribeTap() called

2. Line 90: Check AppData.isSignedIn
   └─→ TRUE

3. Line 91-93: Start loading
   └─→ setState(() { isLoading = true; })
   └─→ Button disabled, Spinner shown

4. Line 97: API call
   └─→ await _channelRepository.toggleSubscription(widget.channelID)
   └─→ THROWS EXCEPTION

5. Line 110: Catch block
   └─→ catch (e)

6. Line 111-113: Stop loading
   └─→ setState(() { isLoading = false; })
   └─→ Button enabled, Text shown

7. Line 116-118: Show error toast
   └─→ Methods.showToast(message: 'Failed to update subscription...')
   └─→ User sees error message

8. Line 120: Debug log
   └─→ print('Subscription error: $e')
   └─→ Error logged for debugging

RESULT: Button returns to enabled state, user sees error message
```

---

## UI State Rendering Matrix

### Rendering Decision Tree (Lines 36-87)

```
Build called
    ↓
┌───────────────────────────────────────────────────────┐
│ Consumer<AppUser> Builder                             │
│ Line 37-38                                            │
└───────────────────────────────────────────────────────┘
    ↓
┌───────────────────────────────────────────────────────┐
│ Get subscription status                               │
│ Line 42-44                                            │
│ if (AppData.isSignedIn)                              │
│   subscriptionstatus = appUser.subscribedTo           │
│     .contains(widget.channelID)                       │
└───────────────────────────────────────────────────────┘
    ↓
┌───────────────────────────────────────────────────────┐
│ Get theme provider & colors                           │
│ Line 47-50                                            │
│ buttonColor, textColor, borderColor                   │
│ (Based on isDarkMode & subscriptionstatus)            │
└───────────────────────────────────────────────────────┘
    ↓
┌───────────────────────────────────────────────────────┐
│ Render OutlinedButton                                 │
│ Line 52-84                                            │
└───────────────────────────────────────────────────────┘
    ↓
    ├─ Properties (Line 52-61):
    │  ├─ onPressed: Line 53
    │  │  ├─ if (isLoading == true) → null (disabled)
    │  │  └─ if (isLoading == false) → onSubscribeTap
    │  └─ style: OutlinedButton.styleFrom
    │     ├─ backgroundColor: buttonColor
    │     ├─ side: BorderSide (borderColor, 2px)
    │     ├─ shape: RoundedRectangleBorder (25 radius)
    │     └─ padding: 15,10,15,10
    │
    └─ Child Row (Line 62-82):
       ├─ if (isLoading == true):
       │  └─ SizedBox (16x16)
       │     └─ CircularProgressIndicator
       │        ├─ strokeWidth: 2
       │        └─ valueColor: textColor (animated)
       │
       └─ if (isLoading == false):
          └─ Text
             ├─ content: subscriptionstatus
             │  ? "Subscribed" : "Subscribe"
             └─ style:
                ├─ color: textColor
                ├─ fontSize: 13
                └─ fontWeight: FontWeight.w500
```

---

## State-to-UI Mapping

### When `isLoading = false`

```
┌────────────────────────────────────┐
│  isLoading = false                 │
└────────────────────────────────────┘
         ↓
    ┌─────┴──────────────┐
    ↓                    ↓
subscriptionstatus   Button State
    ↓                    ↓
┌─────────┐          ┌─────────┐
│  true   │ false    │ ENABLED │
│(Sub'd)  │  (Not)   │ CLICKABLE
└─────────┘ ─────┐   └─────────┘
                 │
         Button Text:
         ├─ if true → "Subscribed"
         └─ if false → "Subscribe"
         
         Visual Content:
         └─ TEXT (not spinner)
```

### When `isLoading = true`

```
┌────────────────────────────────────┐
│  isLoading = true                  │
└────────────────────────────────────┘
         ↓
    ┌─────┴────────────────────┐
    ↓                          ↓
Button State            Visual Content
    ↓                          ↓
┌──────────┐              ┌──────────────┐
│ DISABLED │          │ SPINNER        │
│ UNCLICK  │          │ 16x16          │
│ ABLE     │          │ strokeWidth: 2 │
└──────────┘          │ Animated       │
                      └──────────────────┘
                      
         Note: subscriptionstatus
         remains unchanged during
         loading (not re-evaluated)
```

---

## Code Execution Timeline

### Timeline for Successful API Call

```
T0:    User taps button
       └─→ onSubscribeTap() starts

T1:    Line 90: Check AppData.isSignedIn
       └─→ Returns true

T2:    Line 91-93: setState(() { isLoading = true; })
       └─→ Widget rebuilds with:
           - Button disabled (onPressed = null)
           - CircularProgressIndicator displayed

T3:    Line 97: await _channelRepository.toggleSubscription(channelID)
       └─→ HTTP request sent to backend
       └─→ Function waits for response

T4:    [Network latency - typically 0.5-2 seconds]
       └─→ Spinner animates
       └─→ Button remains disabled
       └─→ User cannot interact

T5:    Response received from API
       └─→ Success: response.subscriberCount = 150

T6:    Line 100: appUser.toggleSubscribedList(widget.channelID)
       └─→ Local user model updated
       └─→ Provider notifies listeners

T7:    Line 103-105: Callback executed
       └─→ onSubscriberCountChanged!(150)
       └─→ Parent widget receives new count

T8:    Line 107-109: setState(() { isLoading = false; })
       └─→ Widget rebuilds with:
           - Button enabled (onPressed = onSubscribeTap)
           - Text displayed ("Subscribed")

T9:    Widget stable
       └─→ Ready for next interaction
```

### Timeline for Failed API Call

```
T0-T3: Same as success path

T4:    [Network latency + processing]

T5:    Exception thrown by API
       └─→ Null response, Network error, etc.

T6:    Line 110: catch(e) block enters
       └─→ Exception object stored in 'e'

T7:    Line 111-113: setState(() { isLoading = false; })
       └─→ Widget rebuilds immediately
       └─→ Button re-enabled
       └─→ Spinner removed

T8:    Line 116-118: Methods.showToast()
       └─→ Toast displayed to user
       └─→ Message: "Failed to update subscription..."
       └─→ Toast auto-hides after 2-3 seconds

T9:    Line 120: print('Subscription error: $e')
       └─→ Error logged to debug console
       └─→ For developer debugging

T10:   Widget stable
       └─→ Ready for retry
```

---

## Button State Lifecycle

```
┌──────────────┐
│   INITIAL    │ isLoading = false
│   ENABLED    │ Text visible
└──────┬───────┘
       │ User taps
       ↓
┌──────────────┐
│   LOADING    │ isLoading = true
│   DISABLED   │ Spinner visible
└──────┬───────┘
       │ (API call in progress)
       │ (0.5-3 seconds typically)
       ↓
    ┌──┴──┐
    ↓     ↓
SUCCESS ERROR
    ↓     ↓
┌───────────────┐   ┌──────────────┐
│ LOCAL STATE  │   │ ERROR TOAST  │
│ UPDATED      │   │ SHOWN        │
│ CALLBACK SENT│   │ STATE RESET  │
└───────┬───────┘   └──────┬───────┘
        │                  │
        └──────┬───────────┘
               ↓
       ┌──────────────┐
       │ RE-ENABLED   │
       │ Ready for    │
       │ next action  │
       └──────────────┘
```

---

## Color/Theme Application

```
Provider.of<ThemeProviderViewModel>(context)
    ↓
    isDarkMode?
    ├─ TRUE (Dark Theme)
    │  ├─ buttonColor = Colors.white (line 48)
    │  ├─ textColor = Colors.black (line 49)
    │  └─ borderColor = Colors.white (line 50)
    │
    └─ FALSE (Light Theme)
       ├─ buttonColor = Colors.black (line 48)
       ├─ textColor = Colors.white (line 49)
       └─ borderColor = Colors.black (line 50)
```

**Note:** Subscription status doesn't affect colors in current implementation (both branches identical)

---

## Error Handling Coverage

```
onSubscribeTap() calls toggleSubscription()
    ↓
    └─ Network Error
       └─ Caught by Line 110: catch(e)
       └─ Toast: "Failed to update subscription..."
       └─ Button re-enabled
    
    └─ API Response Error
       └─ Caught by Line 110: catch(e)
       └─ Toast: "Failed to update subscription..."
       └─ Button re-enabled
    
    └─ Null Response
       └─ Caught by Line 110: catch(e)
       └─ Toast: "Failed to update subscription..."
       └─ Button re-enabled
    
    └─ Any other exception
       └─ Caught by Line 110: catch(e)
       └─ Toast: "Failed to update subscription..."
       └─ Button re-enabled
       
Guarantee: isLoading ALWAYS set to false in catch block
Prevents: Stuck loading state
```

