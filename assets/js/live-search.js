jQuery(document).ready(function($){
   
    let timer;
    jQuery('#live-search').on('keyup', function(){
        clearTimeout(timer);
        let keyword = jQuery(this).val();
        if(keyword.length < 2){
            location.reload(); // simple way
        }
        timer = setTimeout(function(){

            jQuery.ajax({
                url: jst_ajax.ajax_url,
                method: 'POST',
                data: {
                    action: 'live_search',
                    keyword: keyword
                },
                success: function(response){
                    jQuery('#visitor-table-body').html(response);
                }
            });
        }, 300); 
    });
});
