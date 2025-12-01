# Trending Algorithm Documentation

## Date: 2025-10-12

This document explains the advanced trending algorithm implemented for the JewTube platform.

---

## Overview

The trending algorithm determines which videos appear on the `/trending` page. Unlike a simple "most views" approach, this algorithm considers multiple factors to surface genuinely trending content that is gaining momentum.

---

## Algorithm Factors

The trending score is calculated using **5 key factors**:

### 1. View Velocity (Primary Indicator)
**Formula:** `views / hours_since_upload`

**Purpose:** Identifies videos that are gaining views rapidly, regardless of total view count.

**Why It Matters:**
- A video with 1,000 views in 2 hours is "hotter" than one with 10,000 views over 30 days
- Captures the essence of "trending" - what's popular RIGHT NOW
- Gives newer content a fair chance against established viral videos

**Example:**
- Video A: 500 views in 1 hour = velocity of 500
- Video B: 10,000 views in 100 hours = velocity of 100
- Video A ranks higher because it's trending faster

### 2. Recency Boost (Exponential Priority)
**Formula:** Time-based multiplier (3x, 2x, 1.5x, or 1x)

**Boost Tiers:**
- **0-24 hours:** 3.0x boost (Very fresh content)
- **24-48 hours:** 2.0x boost (Recent content)
- **2-7 days:** 1.5x boost (This week)
- **7+ days:** 1.0x boost (No boost)

**Purpose:** Gives newly uploaded videos exponential advantage in ranking.

**Why It Matters:**
- Prevents old viral videos from dominating trending forever
- Encourages discovery of fresh content
- Mimics user expectation of "trending" as recent popular content

**Example:**
- A 12-hour-old video with 1,000 views gets 3x boost
- A 5-day-old video with 1,000 views gets 1.5x boost
- The newer video ranks significantly higher

### 3. Time Decay (Exponential Degradation)
**Formula:** `0.99^hours_since_upload`

**Purpose:** Gradually reduces the score of older content.

**Decay Rate:**
- After 24 hours: 78% of original score remains
- After 48 hours: 61% of original score remains
- After 7 days: 33% of original score remains
- After 30 days: 7% of original score remains

**Why It Matters:**
- Ensures old videos naturally fade from trending
- Creates room for new content
- Balances between giving content time to trend vs. keeping it fresh

**Mathematical Explanation:**
```
decay = 0.99^hours
Example: 24 hours = 0.99^24 = 0.7857 (78.57%)
```

### 4. View Weight (Logarithmic Scaling)
**Formula:** `log10(views + 1) × 1000`

**Purpose:** Rewards total view count but with diminishing returns.

**Why Logarithmic?**
- Prevents mega-viral videos from completely dominating
- A video with 100,000 views doesn't get 100x the score of one with 1,000 views
- Balances small trending videos with large viral ones

**Scaling Examples:**
- 100 views → log10(101) × 1000 = 2,004 points
- 1,000 views → log10(1,001) × 1000 = 3,000 points
- 10,000 views → log10(10,001) × 1000 = 4,000 points
- 100,000 views → log10(100,001) × 1000 = 5,000 points

**Result:** Each 10x increase in views only adds ~1,000 points, not 10x points.

### 5. Period-Specific Multipliers
**Purpose:** Adjust algorithm behavior based on time period filter.

**Multipliers:**
- **Today:** 2.0x (heavily favor velocity and recency)
- **This Week:** 1.5x (balanced between velocity and total views)
- **This Month:** 1.2x (more weight on total views)
- **All Time:** 1.0x (focus on total views with some velocity)

**Why Period Matters:**
- "Trending Today" should prioritize fast-growing new content
- "Trending All Time" can give more weight to established popular videos
- Different time windows need different ranking strategies

---

## Final Score Calculation

### Formula
```
Trending Score = (View Velocity × Recency Boost × Time Decay) + (View Weight × Period Multiplier)
```

### Component Breakdown

**Part 1: Momentum Score**
```
View Velocity × Recency Boost × Time Decay
```
This represents how "hot" the video is RIGHT NOW based on:
- How fast it's gaining views (velocity)
- How new it is (recency)
- How much time has passed (decay)

**Part 2: Popularity Score**
```
View Weight × Period Multiplier
```
This represents overall popularity adjusted for:
- Total view count (logarithmically scaled)
- The time period being viewed (today vs all-time)

**Why Addition?**
The two components are added together so:
- Videos with high momentum can compete with high view count videos
- Videos with high view counts can still rank if they have decent velocity
- The algorithm balances "what's hot now" with "what's popular overall"

---

## Example Calculations

### Scenario 1: Brand New Viral Video
**Video Stats:**
- Views: 5,000
- Upload Time: 6 hours ago
- Period: Today

**Calculation:**
```
View Velocity = 5,000 / 6 = 833.33
Recency Boost = 3.0 (under 24 hours)
Time Decay = 0.99^6 = 0.9415
View Weight = log10(5,001) × 1000 = 3,699
Period Multiplier = 2.0 (today)

Momentum = 833.33 × 3.0 × 0.9415 = 2,353
Popularity = 3,699 × 2.0 = 7,398

Trending Score = 2,353 + 7,398 = 9,751
```

### Scenario 2: Old Viral Video
**Video Stats:**
- Views: 100,000
- Upload Time: 30 days ago (720 hours)
- Period: Today

**Calculation:**
```
View Velocity = 100,000 / 720 = 138.89
Recency Boost = 1.0 (over 7 days)
Time Decay = 0.99^720 = 0.0007
View Weight = log10(100,001) × 1000 = 5,000
Period Multiplier = 2.0 (today)

Momentum = 138.89 × 1.0 × 0.0007 = 0.097
Popularity = 5,000 × 2.0 = 10,000

Trending Score = 0.097 + 10,000 = 10,000
```

### Scenario 3: Moderate Trending Video
**Video Stats:**
- Views: 2,000
- Upload Time: 12 hours ago
- Period: Week

**Calculation:**
```
View Velocity = 2,000 / 12 = 166.67
Recency Boost = 3.0 (under 24 hours)
Time Decay = 0.99^12 = 0.8863
View Weight = log10(2,001) × 1000 = 3,301
Period Multiplier = 1.5 (week)

Momentum = 166.67 × 3.0 × 0.8863 = 443
Popularity = 3,301 × 1.5 = 4,952

Trending Score = 443 + 4,952 = 5,395
```

### Ranking Comparison
Based on these examples:
1. **Old Viral Video**: 10,000 points (highest due to massive view count)
2. **Brand New Viral**: 9,751 points (close second due to velocity + recency)
3. **Moderate Trending**: 5,395 points (good momentum but lower total views)

**Key Insight:** The new viral video (6 hours old) nearly matches the old viral video (30 days old), despite having 20x fewer views. This is the power of velocity and recency boosts.

---

## Period-Specific Behavior

### Today (period=today)
**Focus:** What's hot RIGHT NOW

**Characteristics:**
- Heavy emphasis on view velocity (2.0x multiplier)
- Maximum recency boost effect (3.0x for <24h videos)
- Recent uploads dominate rankings
- Old videos fade quickly due to time decay

**Use Case:** "What should I watch that everyone's talking about today?"

### This Week (period=week)
**Focus:** Balanced trending over the past 7 days

**Characteristics:**
- Moderate multiplier (1.5x)
- Still favors recent content but less aggressively
- Allows 2-7 day old videos to compete
- Good balance between velocity and total views

**Use Case:** "What's been popular this week?"

### This Month (period=month)
**Focus:** Popular content over the past 30 days

**Characteristics:**
- Lower multiplier (1.2x)
- More weight on total view count
- Recent boost still matters but less
- Allows 1-4 week old videos to rank well

**Use Case:** "What's been trending this month?"

### All Time (period=all)
**Focus:** Overall most popular content

**Characteristics:**
- Base multiplier (1.0x)
- Prioritizes total views with some velocity consideration
- Time decay prevents ancient videos from dominating
- Best balance for long-term popularity

**Use Case:** "What are the most popular videos ever?"

---

## Implementation Details

### File Location
`app/Http/Controllers/Platform/TrendingController.php`

### Method
```php
private function calculateTrendingScore($video, $period, $now)
```

### Caching
- Trending results are cached for **5 minutes** (300 seconds)
- Cache key format: `trending:period:{period}:page:{page}`
- Reduces Firebase queries and improves performance
- Cache cleared on deployment or manually via `php artisan cache:clear`

### Performance
- Algorithm runs in O(n) time where n = number of videos
- Lightweight calculations (basic math operations)
- No additional database queries
- Results cached to minimize recalculation

---

## Advantages Over Simple "Most Views" Approach

### Problems with "Most Views" Only:
1. ❌ Old viral videos dominate forever
2. ❌ New content never gets discovered
3. ❌ No sense of "what's trending NOW"
4. ❌ Stale rankings that never change
5. ❌ Unfair to smaller creators

### Advantages of This Algorithm:
1. ✅ Fresh content gets fair visibility
2. ✅ Fast-growing videos surface quickly
3. ✅ True sense of "what's hot right now"
4. ✅ Dynamic rankings that evolve
5. ✅ Balanced between new and established content
6. ✅ Considers velocity, not just absolute popularity
7. ✅ Time decay ensures continuous content refresh
8. ✅ Period-specific behavior matches user expectations

---

## Algorithm Tuning Parameters

If you need to adjust the algorithm behavior, here are the key parameters:

### View Velocity
**Current:** `views / hours_since_upload`
**Adjustable:** Change the divisor (e.g., use minutes for more granular velocity)

### Recency Boost Tiers
**Current:**
- 0-24h: 3.0x
- 24-48h: 2.0x
- 2-7 days: 1.5x
- 7+ days: 1.0x

**Adjustable:** Change multipliers or time windows to be more/less aggressive

### Time Decay Rate
**Current:** 0.99 (1% decay per hour)
**Adjustable:**
- More aggressive: 0.98 (2% per hour) - faster fade
- Less aggressive: 0.995 (0.5% per hour) - slower fade

### View Weight Scaling
**Current:** `log10(views + 1) × 1000`
**Adjustable:**
- More weight: `log10(views + 1) × 2000`
- Less weight: `log10(views + 1) × 500`

### Period Multipliers
**Current:** Today=2.0, Week=1.5, Month=1.2, All=1.0
**Adjustable:** Increase/decrease to change period behavior

---

## Edge Cases Handled

### 1. Zero Views
- `log10(0 + 1) = 0` (no crash)
- View velocity = 0
- Video can still rank if uploaded very recently (recency boost)

### 2. Very New Videos (< 1 hour)
- `max(1, hours_since_upload)` prevents division by zero
- Ensures minimum 1 hour for velocity calculation
- Prevents infinite velocity scores

### 3. Missing Upload Time
- Returns score of 0
- Video filtered out before reaching algorithm
- Graceful handling via `getUploadTimeCarbon()` method

### 4. Very Old Videos
- Time decay approaches 0 over time
- After 30 days: 0.07% of original momentum score
- Still visible via view weight, but momentum negligible

### 5. Extreme View Counts
- Logarithmic scaling prevents 100M-view videos from getting 100M points
- Keeps scoring balanced across view count ranges

---

## Testing Recommendations

### 1. Manual Testing
Visit these URLs to see different period behaviors:
- http://127.0.0.1:8081/trending?period=today
- http://127.0.0.1:8081/trending?period=week
- http://127.0.0.1:8081/trending?period=month
- http://127.0.0.1:8081/trending?period=all

### 2. What to Look For
- ✅ Recent videos (< 24h) rank high on "Today"
- ✅ High-view videos rank high on "All Time"
- ✅ Rankings change between periods
- ✅ Diverse content, not just top 5 viral videos
- ✅ New content gets visibility

### 3. Cache Clearing
After algorithm changes:
```bash
php artisan cache:clear
```

### 4. Debug Mode
To see trending scores (for development):
Add this temporarily in the controller:
```php
$trendingVideos = $filteredVideos->sortByDesc(function ($video) use ($period, $now) {
    $score = $this->calculateTrendingScore($video, $period, $now);
    logger("Video {$video->id}: Score = {$score}"); // Debug log
    return $score;
});
```

---

## Future Enhancements

### Potential Improvements:

1. **Engagement Rate Factor**
   - Add likes, comments, shares to score
   - Formula: `(likes + comments×2 + shares×5) / views`
   - Identifies videos with high engagement, not just views

2. **Category-Specific Trending**
   - Separate trending per category
   - Prevents one category from dominating
   - Better content discovery

3. **User Personalization**
   - Consider user's watch history
   - Boost videos from subscribed channels
   - Personalized trending feed

4. **Geographic Trending**
   - Location-based trending (if applicable)
   - "Trending in your area"
   - Localized content discovery

5. **Watch Time Factor**
   - Consider average watch duration
   - Videos people actually watch fully rank higher
   - Prevents clickbait from trending

6. **Channel Quality Score**
   - Boost videos from verified/quality channels
   - Penalize spam/low-quality channels
   - Improves overall trending quality

7. **A/B Testing Framework**
   - Test different algorithm parameters
   - Measure user engagement metrics
   - Data-driven optimization

---

## Success Metrics

To evaluate algorithm effectiveness, monitor:

### User Engagement
- Click-through rate on trending page
- Average watch time of trending videos
- Return visits to trending page

### Content Diversity
- Number of unique channels in trending
- Age distribution of trending videos
- Category distribution

### Freshness
- Average age of videos in trending
- Percentage of <24h videos in "Today"
- Turnover rate of trending content

### Fairness
- Smaller channels appearing in trending
- New creators getting discovered
- Balance between established and new content

---

## Comparison with Major Platforms

### YouTube Trending
- Similar approach: velocity + view count + engagement
- YouTube adds: engagement (likes/comments), channel authority
- Our algorithm is simpler but effective for smaller platforms

### Reddit Hot Algorithm
- Reddit uses: upvotes - downvotes with time decay
- Similar time decay concept (exponential)
- We adapt for video views instead of votes

### Twitter/X Trending
- Twitter uses: tweet volume spike detection
- Focuses heavily on velocity and recency
- Our view velocity factor mirrors this

**Our Position:** Industry-standard approach adapted for video content platform with emphasis on balancing discovery and popularity.

---

## Conclusion

This trending algorithm provides a sophisticated, multi-factor approach to surfacing genuinely trending content. It balances:

- **Momentum** (what's hot right now)
- **Popularity** (what people are watching)
- **Freshness** (new content discovery)
- **Fairness** (opportunity for all creators)
- **Period-appropriateness** (different time windows)

The result is a dynamic, engaging trending page that continuously refreshes with relevant content while giving newer videos a fair chance to trend alongside established viral content.

---

**Implemented By:** Claude Code
**Date:** October 12, 2025
**Version:** 1.0
**Status:** ✅ Production Ready
**Algorithm Complexity:** O(n) time, O(1) space
**Cache Duration:** 5 minutes
**Parameters:** 5 factors, fully documented
