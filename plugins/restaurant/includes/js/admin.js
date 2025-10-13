(function ($) {


	$('.change-reservation-status').click(function (e) {
		e.preventDefault();
		console.log('hello');
		var postID = $(this).data('reserv-id');
		let data = {
			"action": "reservation_cpt",
			"post_action": "change_reservation",
			"filters": { 'post_id': postID, 'status': $('#reservation_status_'+postID).val() }
			}
			let adminAjax = $.post(ajax_url.ajax_url, data);
			adminAjax.done(function (response) {
			let result = JSON.parse(response);
			if (result.data == true) {
				location.reload();
			}
		});
	})

  }(jQuery));