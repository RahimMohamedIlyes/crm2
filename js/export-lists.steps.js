$(document).ready(function() {
    
    if($('#exportListEmail').length > 0) {
        
        var ck_options = {
            height: '400px',
            toolbar: [
                ['Bold', 'Italic', 'Underline'],
                ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'],
                ['NumberedList', 'BulletedList'],
                ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'],		  		
                ['Format','BGColor']
            ]
        };
        CKEDITOR.replace('exportListEmail', ck_options).on('change', function() {
            console.log("OK");
        });
    }
});

function printPages() {
    window.print();
};

function postEmail(form_id, force) {
    
    var message = "Attention! Un courriel contenant votre message et les fiches clients sera envoyé au destinataire !\n\rDésirez-vous continuer?";
    var $form = $('#' + form_id);
    
    if(force || confirm(message)) {
        
        $('#sendEmailForm').submit();
    }
    
    return false;
};