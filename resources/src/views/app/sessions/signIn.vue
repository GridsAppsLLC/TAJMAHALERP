<template>
    <div class="auth-layout-wrap">
        <div class="auth-content">
            <div class="card o-hidden taj-login-card">
                <div class="row">
                    <div class="col-md-12">
                        <div class="p-4">
                            <div class="auth-logo text-center mb-30">
                                <img :src="'/images/logo-login.png'">
                            </div>
                            <h1 class="mb-3 text-18 taj-login-title">{{$t('SignIn')}}</h1>
                            <validation-observer ref="submit_login">
                                <b-form @submit.prevent="Submit_Login">
                                    <validation-provider
                                        name="Email Address"
                                        :rules="{ required: true}"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group :label="$t('username')" class="text-12 taj-login-field">
                                            <b-form-input
                                                :state="getValidationState(validationContext)"
                                                aria-describedby="Email-feedback"
                                                class="form-control-rounded"
                                                type="text"
                                                v-model="email"
                                                email
                                            ></b-form-input>
                                            <b-form-invalid-feedback style="color:  #d19d18;" id="Email-feedback">{{
                                                validationContext.errors[0] }}
                                            </b-form-invalid-feedback>
                                        </b-form-group>
                                    </validation-provider>

                                    <validation-provider
                                        name="Password"
                                        :rules="{ required: true}"
                                        v-slot="validationContext"
                                    >
                                        <b-form-group :label="$t('password')" class="text-12 taj-login-field">
                                            <b-form-input
                                                :state="getValidationState(validationContext)"
                                                aria-describedby="Password-feedback"
                                                class="form-control-rounded"
                                                type="password"
                                                v-model="password"
                                            ></b-form-input>
                                            <b-form-invalid-feedback
                                                id="Password-feedback"
                                                style="color:  #d19d18;"
                                            >{{ validationContext.errors[0] }}
                                            </b-form-invalid-feedback>
                                            <b-form-checkbox v-model="remember" class="taj-login-check mt-2 mb-2 mr-sm-2 mb-sm-0">{{$t('remember')}}</b-form-checkbox>

                                        </b-form-group>
                                    </validation-provider>

                                    <b-button
                                        type="submit"
                                        tag="button"
                                        class="btn-rounded btn-block mt-2 taj-login-button"
                                        variant="primary mt-2"
                                        :disabled="loading"
                                    >{{$t('SignIn')}}
                                    </b-button>
                                    <div v-once class="typo__p" v-if="loading">
                                        <div class="spinner sm spinner-primary mt-3"></div>
                                    </div>
                                </b-form>
                            </validation-observer>

                            <div class="mt-3 text-center">
                                <a href="/password/reset" class="taj-login-link">
                                    <u>{{$t('Forgot_Password')}}</u>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    import {mapGetters, mapActions} from "vuex";
    import NProgress from "nprogress";

    export default {
        metaInfo: {
            title: "SignIn"
        },
        data() {
            return {
                email: "",
                password: "",
                remember: "",
                userId: "",
                bgImage: require("./../../../assets/images/photo-wide-4.jpg"),
                loading: false
            };
        },
        computed: {
            ...mapGetters(["isAuthenticated", "error"])
        },

        methods: {
            //------------- Submit Form login
            Submit_Login() {
                this.$refs.submit_login.validate().then(success => {
                    if (!success) {
                        this.makeToast(
                            "danger",
                            this.$t("Please_fill_the_form_correctly"),
                            this.$t("Failed")
                        );
                    } else {
                        this.Login();
                    }
                });
            },

            getValidationState({dirty, validated, valid = null}) {
                return dirty || validated ? valid : null;
            },

            Login() {
                let self = this;
                // Start the progress bar.
                NProgress.start();
                NProgress.set(0.1);
                self.loading = true;
                axios
                    .post("/login", {
                            username: self.email,
                            password: self.password,
                            remember: self.remember
                        },
                        {
                            baseURL: '',
                        })
                    .then(response => {

                        this.makeToast(
                            "success",
                            this.$t("Successfully_Logged_In"),
                            this.$t("Success")
                        );

                        window.location = '/';

                        NProgress.done();
                        this.loading = false;
                    })
                    .catch(error => {
                        NProgress.done();
                        this.loading = false;
                        this.makeToast(
                            "danger",
                            this.$t("Incorrect_Login"),
                            this.$t("Failed")
                        );
                    });
            },

            //------ Toast
            makeToast(variant, msg, title) {
                this.$root.$bvToast.toast(msg, {
                    title: title,
                    variant: variant,
                    solid: true
                });
            }
        }
    };
</script>
<style scoped>
    .taj-login-card {
        background: linear-gradient(180deg, #111 0%, #050505 100%);
        border: 1px solid rgba(213, 183, 47, 0.48);
        border-radius: 8px;
        box-shadow: 0 24px 70px rgba(0, 0, 0, 0.58), 0 0 0 1px rgba(213, 183, 47, 0.12) inset;
        color: #f8f1d8;
        overflow: hidden;
    }

    .taj-login-card::before {
        content: "";
        display: block;
        height: 4px;
        background: linear-gradient(90deg, transparent, #d5b72f, transparent);
    }

    .taj-login-title {
        color: #d5b72f;
        font-weight: 700;
        text-align: right;
    }

    .taj-login-field {
        color: #f8f1d8;
    }

    .taj-login-field >>> label,
    .taj-login-check {
        color: #f8f1d8;
    }

    .taj-login-field >>> .form-control {
        background: #000;
        border: 1px solid rgba(213, 183, 47, 0.55);
        color: #fff;
        box-shadow: none;
    }

    .taj-login-field >>> .form-control:focus {
        background: #050505;
        border-color: #d5b72f;
        color: #fff;
        box-shadow: 0 0 0 0.2rem rgba(213, 183, 47, 0.18);
    }

    .taj-login-check >>> .custom-control-label::before {
        background-color: #000;
        border-color: rgba(213, 183, 47, 0.65);
    }

    .taj-login-check >>> .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #d5b72f;
        border-color: #d5b72f;
    }

    .taj-login-button {
        background: #d5b72f !important;
        border-color: #d5b72f !important;
        color: #000 !important;
        font-weight: 700;
    }

    .taj-login-button:hover,
    .taj-login-button:focus {
        background: #f0cf45 !important;
        border-color: #f0cf45 !important;
        box-shadow: 0 0 0 0.2rem rgba(213, 183, 47, 0.22);
    }

    .taj-login-link {
        color: #d5b72f;
    }

    .taj-login-link:hover {
        color: #f0cf45;
    }
</style>
