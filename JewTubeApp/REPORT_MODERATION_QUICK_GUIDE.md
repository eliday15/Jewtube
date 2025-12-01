# Report Moderation - Quick Reference Guide 📋

**For:** JewTube Admin Team
**Last Updated:** November 7, 2025

---

## 🚀 Quick Start

### Accessing Reports:
1. Log into admin panel
2. Navigate to **Content Review → Reports** in the sidebar
3. You'll see the Report Management dashboard

---

## 📊 Understanding the Dashboard

### Stats Cards (Top of Page):
- **All Reports**: Total number of reports ever submitted
- **Pending**: Reports awaiting review (🟡 Yellow)
- **Under Review**: Reports you're currently investigating (🔵 Blue)
- **Resolved**: Reports that have been resolved (🟢 Green)

### Filter Tabs:
Click any tab to filter reports by status:
- **All** - Shows everything
- **Pending** - New reports needing attention
- **Under Review** - Reports you marked for investigation
- **Resolved** - Successfully handled reports
- **Dismissed** - Invalid or spam reports

---

## 🔍 Finding Reports

### Search Bar:
Type any of these to search:
- Reporter's name
- Reporter's email
- Report ID (e.g., #123)

### Type Filter:
Select what type of content was reported:
- **Video** - Video content reports
- **Comment** - Comment reports
- **Channel** - Channel reports
- **User** - User profile reports

### Combined Example:
1. Click "Pending" tab
2. Select "Video" from type dropdown
3. Type reporter email in search
4. Click "Filter"

**Pro Tip:** Click "Reset" to clear all filters

---

## 👀 Reviewing a Report

### To View Details:
1. Find report in the list
2. Click the **👁️ eye icon** on the right
3. Detail page opens

### What You'll See:

#### Left Side (Main Content):
- **Report Information**
  - What type (video/comment/channel/user)
  - Why they reported it (reason)
  - Additional details they provided
  - When it was submitted

- **Reporter Information**
  - Who reported it
  - Their email
  - User ID (for reference)

- **Reported Item**
  - For videos: Thumbnail, title, views, likes
  - For comments: Full comment text
  - For channels: Channel name, description
  - Link to view the actual content

#### Right Side (Actions):
- Quick action buttons
- Metadata (ID, timestamps)

---

## ⚡ Taking Action on Reports

### Option 1: Mark as Under Review
**When to use:** You need time to investigate

**How:**
1. Click "Mark as Under Review" button
2. Confirm in the popup
3. Status changes to 🔵 Under Review

**What happens:** Report moves to "Under Review" tab, signaling to other admins you're handling it.

---

### Option 2: Resolve Report
**When to use:** Report was valid and you've taken action (removed content, warned user, etc.)

**How:**
1. Click "Mark as Resolved" button
2. Popup asks for resolution notes
3. Type what action you took (e.g., "Video removed. User warned.")
4. Click "Yes, resolve it!"

**What happens:**
- Report marked as resolved
- Your admin name and timestamp saved
- Your notes saved (visible in resolution history)
- Reporter can see status changed to "resolved" in their app

**Important:** Always write clear notes explaining what you did!

---

### Option 3: Dismiss Report
**When to use:** Report is invalid, spam, or doesn't violate policies

**How:**
1. Click "Dismiss Report" button
2. Popup asks for dismissal reason
3. Type why it's being dismissed (e.g., "Content doesn't violate policy")
4. Click "Yes, dismiss it!"

**What happens:**
- Report marked as dismissed
- Your admin name and timestamp saved
- Your notes saved (visible to other admins)

**Important:** Explain why it was dismissed for future reference!

---

### Option 4: Delete Report
**When to use:** Rarely - only for duplicate or test reports

**How:**
1. Click "Delete Report" button
2. Confirm deletion (⚠️ cannot be undone!)

**What happens:** Report permanently removed from database

**Warning:** This should rarely be used. Usually better to dismiss with notes.

---

## 🎯 Bulk Actions (Processing Multiple Reports)

### When to Use:
- Multiple similar spam reports
- Batch processing pending reports
- End-of-shift cleanup

### How to Use Bulk Actions:

1. **Select Reports:**
   - Click checkbox next to each report you want to process
   - Or click checkbox in table header to select all on page

2. **Open Bulk Action Menu:**
   - Click the **⚙️ gear icon** button

3. **Choose Action:**
   - **Blue Button**: Mark as Under Review
   - **Green Button**: Mark as Resolved
   - **Gray Button**: Mark as Dismissed

4. **Provide Notes (if resolving/dismissing):**
   - Second popup appears
   - Type admin notes (optional but recommended)
   - Click "Confirm"

5. **Confirmation:**
   - Success message shows: "5 reports marked as resolved"
   - Page refreshes to show updated statuses

**Pro Tip:** Process reports in batches of 5-10 for easier tracking

---

## 📋 Report Categories (The 10 Reasons)

Users can report content for these reasons:

1. **Sexual Content** - Explicit or pornographic material
2. **Violent or repulsive content** - Graphic violence, gore
3. **Misinformation** - False or misleading information
4. **Terrorism** - Terrorist content or recruitment
5. **Infringes my rights** - Copyright, trademark, privacy violations
6. **Spam or misleading** - Spam, scams, clickbait
7. **Promotes harmful or dangerous acts** - Self-harm, dangerous challenges
8. **Harassment or bullying** - Targeted harassment
9. **Hateful or abusive content** - Hate speech, discrimination
10. **Other** - Anything else

---

## 🔔 Best Practices

### DO:
✅ Review reports within 24 hours
✅ Always add notes when resolving/dismissing
✅ Check the actual content before making decisions
✅ Be consistent with similar reports
✅ Mark as "Under Review" if you need time to investigate
✅ Look at reporter's history for context

### DON'T:
❌ Dismiss reports without checking content
❌ Resolve without taking appropriate action
❌ Leave reports in "Under Review" indefinitely
❌ Delete reports (use dismiss instead)
❌ Process too many at once without careful review
❌ Forget to add admin notes

---

## 🎨 Understanding Status Colors

| Color | Status | Meaning |
|-------|--------|---------|
| 🟡 Yellow | Pending | Needs review |
| 🔵 Blue | Under Review | Being investigated |
| 🟢 Green | Resolved | Action taken |
| ⚫ Gray | Dismissed | Invalid/spam |

---

## ⏰ Workflow Examples

### Example 1: Valid Video Report

1. See new report in "Pending" tab
2. Click to view details
3. Watch the reported video using "View Video" link
4. Video violates policy → Click "Mark as Resolved"
5. Add notes: "Video removed for policy violation. User given 1st strike."
6. Done! ✅

### Example 2: Spam Report

1. See report for "Other" reason
2. Click to view details
3. Check content - it's fine, reporter is spamming
4. Click "Dismiss Report"
5. Add notes: "No policy violation. Appears to be spam report."
6. Done! ✅

### Example 3: Need Investigation

1. See report for "Misinformation"
2. Click to view details
3. Content is complex, need to fact-check
4. Click "Mark as Under Review"
5. Do research/consultation
6. Come back later and resolve or dismiss with notes
7. Done! ✅

### Example 4: Bulk Spam

1. Notice 10 reports from same user reporting random content
2. Select all 10 using checkboxes
3. Click bulk action ⚙️ button
4. Choose "Mark as Dismissed"
5. Add notes: "Spam reports from user XYZ"
6. All 10 processed! ✅

---

## 🆘 Common Questions

**Q: How long do I have to review a report?**
A: Try to review within 24 hours. Critical reports (violence, etc.) should be reviewed immediately.

**Q: What if I'm not sure if content violates policy?**
A: Mark as "Under Review" and consult with team lead or senior moderator.

**Q: Can I see who else reviewed a report?**
A: Yes! If resolved/dismissed, the detail page shows which admin handled it and when.

**Q: What happens if I accidentally delete a report?**
A: It's permanent. Contact tech team immediately if this happens.

**Q: Can users see my admin notes?**
A: No. Admin notes are internal only. Users only see status changes.

**Q: What if the same content is reported multiple times?**
A: Handle the first one, then bulk dismiss the duplicates with note "Duplicate of #123"

**Q: Should I contact the user who reported?**
A: No. The system handles notifications automatically when status changes.

---

## 📞 Need Help?

**Technical Issues:**
- Contact: Tech Support Team
- Email: tech@jewtube.com

**Policy Questions:**
- Contact: Moderation Team Lead
- Slack: #moderation-help

**Urgent Reports (violence, terrorism, etc.):**
- Escalate immediately to senior moderator
- Mark as "Under Review" while escalating

---

## 🎓 Training Resources

1. **Community Guidelines**: [Link to guidelines]
2. **Content Policy**: [Link to policy]
3. **Moderation Training Video**: [Link to video]
4. **Weekly Moderation Meetings**: Tuesdays 2PM

---

**Remember:** You're protecting our community! Take your time, be fair, and document everything.

When in doubt, ask for help! 💪
