@foreach ($channels as $channel)
    <div class="channel-card bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden hover:shadow-xl transition-shadow duration-300">
        <div class="p-6">
            <!-- Channel Avatar -->
            <div class="flex justify-center mb-4 relative">
                <img src="{{ $channel->getChannelThumbnail() }}"
                     alt="{{ $channel->getChannelName() }}"
                     class="w-20 h-20 rounded-full border-4 border-red-600 object-cover"
                     onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($channel->getChannelName()) }}&background=dc2626&color=fff&size=128'">
                @if($channel->isVerified())
                    <span class="absolute bottom-0 right-1/2 translate-x-10 bg-white rounded-full p-1" title="Verified Channel">
                        <i class="fas fa-check-circle text-blue-500 text-lg"></i>
                    </span>
                @endif
            </div>

            <!-- Channel Info -->
            <div class="text-center mb-4">
                <h3 class="font-bold text-gray-900 text-lg mb-1 truncate">
                    {{ $channel->getChannelName() }}
                </h3>
            </div>

            <!-- Stats -->
            <div class="flex justify-center gap-4 mb-4 text-sm">
                <div class="text-center">
                    <i class="fas fa-users text-gray-400"></i>
                    <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getSubscriberCount()) }}</span>
                </div>
                <div class="text-center">
                    <i class="fas fa-film text-gray-400"></i>
                    <span class="ml-1 text-gray-700 font-medium">{{ number_format($channel->getVideoCount()) }}</span>
                </div>
            </div>

            <!-- Dates -->
            <div class="border-t border-gray-200 pt-3 space-y-1 text-xs text-gray-500">
                @if($channel->recentUploadTime)
                    @php
                        $uploadTime = $channel->recentUploadTime;
                        if ($uploadTime instanceof \Google\Cloud\Firestore\Timestamp) {
                            $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime->get()->getTimestamp());
                        } elseif ($uploadTime instanceof \DateTime) {
                            $uploadCarbon = \Carbon\Carbon::instance($uploadTime);
                        } elseif ($uploadTime instanceof \Carbon\Carbon) {
                            $uploadCarbon = $uploadTime;
                        } elseif (is_numeric($uploadTime)) {
                            $uploadCarbon = \Carbon\Carbon::createFromTimestamp($uploadTime);
                        } elseif (is_string($uploadTime)) {
                            $uploadCarbon = \Carbon\Carbon::parse($uploadTime);
                        } else {
                            $uploadCarbon = null;
                        }
                    @endphp
                    <div class="flex items-center">
                        <i class="fas fa-upload mr-2 w-4"></i>
                        <span>{{ $uploadCarbon ? $uploadCarbon->diffForHumans() : 'Unknown' }}</span>
                    </div>
                @endif
                @if($channel->createdAt)
                    @php
                        $createdAt = $channel->createdAt;
                        if ($createdAt instanceof \Google\Cloud\Firestore\Timestamp) {
                            $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt->get()->getTimestamp());
                        } elseif ($createdAt instanceof \DateTime) {
                            $createdCarbon = \Carbon\Carbon::instance($createdAt);
                        } elseif ($createdAt instanceof \Carbon\Carbon) {
                            $createdCarbon = $createdAt;
                        } elseif (is_numeric($createdAt)) {
                            $createdCarbon = \Carbon\Carbon::createFromTimestamp($createdAt);
                        } elseif (is_string($createdAt)) {
                            $createdCarbon = \Carbon\Carbon::parse($createdAt);
                        } else {
                            $createdCarbon = null;
                        }
                    @endphp
                    <div class="flex items-center">
                        <i class="fas fa-calendar-plus mr-2 w-4"></i>
                        <span>Created {{ $createdCarbon ? $createdCarbon->diffForHumans() : 'unknown time' }}</span>
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <div class="flex gap-2 mt-4">
                <a href="{{ route('platform.channel', $channel->id) }}"
                   class="flex-1 bg-red-600 text-white text-center py-2 rounded-lg hover:bg-red-700 transition text-sm font-medium">
                    <i class="fas fa-eye mr-1"></i>View Channel
                </a>
            </div>
        </div>
    </div>
@endforeach
