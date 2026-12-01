@foreach($conversations as $conv)
    @include('inbox.partials.conversation-item', ['conv' => $conv, 'selectedConversationId' => $selectedConversationId])
@endforeach
