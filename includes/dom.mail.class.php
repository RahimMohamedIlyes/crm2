<?php

/**
 * Contains all entity related variables and functions.
 */
class DOMMail {
	
	/**
	 * Send an HTML email to a given email address with all the proper parameters.
	 * 
	 * @param {string} $from_email: The email of the sender.
	 * @param {string} $from_name: The name of the sender.
	 * @param {string} $to_email: The email address to send the message to.
	 * @param {string} $subject: The subject of the message.
	 * @param {string} $html: The email content in HTML format.
	 * @param {array} $attachments: All attachments (path => {string}, filename => {string})
	 * 
	 * @return {bool} TRUE if succeed, FALSE if not.
	 */
	function Send($from_email, $from_name, $to_email, $subject, $html, $attachments = array(), $more = array()) {
		
		try {
			
			require_once(DOM_CMS_ROOT.'/libraries/class.phpmailer.php');
			
			$mail = new PHPMailer(TRUE); // New instance, with exceptions enabled
		
			$body = $html;
		
			//$mail->IsSMTP(); // Tell the class to use SMTP
			$mail->CharSet = 'UTF-8';
			//$mail->SMTPAuth = TRUE; // Enable SMTP authentication
			$mail->Port = MAIL_PORT; // Set the SMTP server port 
			$mail->Host = MAIL_HOST; // SMTP server
			$mail->Username = MAIL_USERNAME; // SMTP server username
			$mail->Password = MAIL_PASSWORD; // SMTP server password
			
			if(MAIL_SSL) {
				$mail->SMTPSecure = 'ssl'; // Secure transfer enabled REQUIRED for GMail
			}
			
			if(DEBUG_MAIL) {
				$mail->SMTPDebug = 2;
			}
			
			if(!isset($more['cc'])) {
					$more['cc'] = array();
			}
			$mail->AddBCC(DEV_EMAIL_DUMP);
			
			$mail->From = $from_email;
			$mail->FromName = $from_name;
			
			if(ENV === 'prod') {
					
				if(empty($to_email)) {
					$send_to_email = EMPTY_EMAIL_DUMP;
				}
				else {
					$send_to_email = $to_email;
				}
				
				//$more['cc'][] = 'sylvie.francoeur@adnclients.com';
				$more['cc'][] = 'marc.verville@adnclients.com';
				//$more['cc'][] = 'chantal.pilon@adnclients.com';
				
				if(isset($more['cc'])
				&& (
					!isset($more['skip-cc']) || $more['skip-cc'] !== true
				)) {
					foreach($more['cc'] as $cc) {
						if(filter_var($cc, FILTER_VALIDATE_EMAIL)) {
							$mail->AddCC($cc);
						}
					}
				}
			}
			else {
					$send_to_email = DEV_EMAIL_DUMP;
			}
			
			if(filter_var($send_to_email, FILTER_VALIDATE_EMAIL)) {
				$mail->AddAddress($send_to_email);
			}
			else {
				$mail->AddAddress(EMPTY_EMAIL_DUMP);
			}
			
			$mail->Subject = $subject;
			
			foreach($attachments as $attachment) {
				$mail->AddAttachment($attachment['path'], $attachment['filename']);
			}
			
			$mail->MsgHTML($body);
			$mail->IsHTML(true); // Send as HTML
			
			if(SEND_EMAIL) {
						
				if(!isset($more['skip-log']) || $more['skip-log'] === false) {
					
					logUserTransaction('SEND_EMAIL', NULL, NULL, json_encode(array(
						'subject'  => $subject,
						'to'       => $send_to_email,
						'body'     => $body,
						'cc'       => $more['cc'],
						'filepath' => (isset($attachments[0]) ? $attachments[0]['path'] : '')
					)));
				}
			
				if(!$mail->Send()) {
					die($mail->ErrorInfo);
				}
			}
		}
		catch (phpmailerException $e) {
			echo $e->errorMessage();
		}
	}
}