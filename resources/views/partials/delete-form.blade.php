{{-- The detached half of an edit screen's delete control.

     A delete posts to another route with another verb, so it cannot be the
     same <form> as the edit — and it cannot be nested inside it either, because
     browsers unpick nested forms in ways nobody wants. This renders the form on
     its own, empty and out of the flow; the button that submits it sits in the
     card's own button row and reaches this by id through the HTML `form`
     attribute, which is exactly what that attribute is for. The activity log's
     bulk delete has worked this way since it was built.

     Placed after the edit form rather than before it: the tab order follows the
     document, and a hidden form with nothing focusable in it is a no-op either
     way, but the reading order of the source should still match the screen.

     Expects: $id (matching the button's $form), $action, $confirm. --}}
<form id="{{ $id }}" action="{{ $action }}" method="POST" class="hidden"
      onsubmit="return confirm('{{ $confirm }}');">
    @csrf
    @method('DELETE')
</form>
