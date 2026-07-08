<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use App\ApiCode;
use App\Http\Requests\ResetPasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Validator;
use App\Models\User;
use Str;
use Auth;
use Mail;
use Hash;

class ForgotPasswordController extends Controller
{
  public function forgot(Request $request)
  {
      //dd($request->all());
        $validation = Validator::make($request->all(),[ 
            'email' => 'required|email'
        ]);
        
        if ($validation->fails())
        {
            return response()->json(['status'=>401,'success'=>false, 
            'error' => $validation->messages()]);
        }
        else{
            
            $getUserEmail =  request()->validate(['email' => 'required|email']);

            if(isset($getUserEmail) && $getUserEmail !="")
            {
                $user=User::where('email',$request->email)->first();
                if(empty($user)) {
                      return response()->json(['status'=>401,'success'=>false ,"message" => 'This email is not registered in system']);
                }
                Password::sendResetLink($getUserEmail);

                return response()->json(['status'=>200,'success'=>true ,"message" => 'Authentication successful! A password reset link has been sent to your registered email. You can change your password from there.']);
            }

        }
    }
	public function changePassword(ResetPasswordRequest $request){
		
		
		$validation = Validator::make($request->all(), [ 
			'email'    => 'required|email',
			'token'    => 'required|string',
			'password' => 'required|string|confirmed'
		]);

		if ($validation->fails()) {
			return response()->json([
				'status'  => 401,
				'success' => false,
				'error'   => $validation->messages()
			], 401);
		}

		$reset_password_status = Password::reset(
			$request->validated(),
			function ($user, $password) {
				$user->password = bcrypt($password);
				$user->save();
			}
		);

		if ($reset_password_status === Password::INVALID_TOKEN) {
			return response()->json([
				'status'  => 400,
				'success' => false,
				'message' => 'Invalid or expired reset token.'
			], 400);
		}

		return response()->json([
			'status'  => 200,
			'success' => true,
			'message' => 'Password has been successfully changed.'
		], 200);
	}


    public function changePasswordPhone(Request $request)
   {
     $rules = array(
                'password'       => 'required|max:15|min:6|same:confirm_password',
                'confirm_password'   => 'required|max:15|min:6|same:password',
            );

            $validator = Validator::make($request->all(), $rules);

            // process the login
            if ($validator->fails()) {
                $result['result'] = $validator->errors();

                foreach ($result['result']->all() as $error) {
                    $mesg[] = $error;
                    $message = implode(' ', $mesg);
                }

                $result['message'] = $message;
                $result['status'] = 401;
                 $result['success'] = false;
                return response()->json(['result' => $result]);
            }

            $newpass = $request->password;
            $confirmpass = $request->confirm_password;

                if ($newpass == $confirmpass) {
                    User::where('id', Auth::id())->update(['password' => Hash::make($newpass)]);

                    $message = 'Your password changed successfully! Please login with new password.';
                    $result['message'] = $message;
                     $result['status'] = 200;
                 $result['success'] = true;
                    return response()->json(['result' => $result]);
                } else {
                    $validator = "New password and Confirm password should match.";
                    $result['message'] = $validator;
                     $result['status'] = 401;
                 $result['success'] = false;
                    return response()->json(['result' => $result]);
                }
           

   }


}
