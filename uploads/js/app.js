$(function(){
  function updateCartCount(count){ $('#cart-count').text(count); }
  $('.add-to-cart').on('click', function(){
    $.post('api/add_to_cart.php', {id: $(this).data('id')}, function(r){
      try{ var data = JSON.parse(r); updateCartCount(data.count); }catch(e){}
    });
  });
  $('#cart-body').on('change','.qty', function(){
    var tr = $(this).closest('tr');
    var id = tr.data('id'); var qty = parseInt($(this).val(),10)||1;
    $.post('api/cart_update.php', {id:id, qty:qty}, function(r){
      location.reload();
    });
  }).on('click','.remove', function(){
    var tr = $(this).closest('tr');
    var id = tr.data('id');
    $.post('api/cart_update.php', {id:id, qty:0}, function(){ location.reload(); });
  });
  $('#apply-coupon').on('click', function(){
    var code = $('#coupon').val();
    var total = parseFloat($('#cart-total').text())||0;
    $.post('api/apply_coupon.php', {code:code, total:total}, function(r){
      try{ var d = JSON.parse(r); $('#cart-total').text(d.grand.toFixed(2)); }catch(e){}
    });
  });
});