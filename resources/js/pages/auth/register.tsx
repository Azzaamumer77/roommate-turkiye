import { useLocale, useT } from '@/lib/i18n';
import { useState } from 'react';
import { Select } from '@/components/rm/ui';
import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
    publisherTypes: string[];
};

export default function Register({ passwordRules, publisherTypes }: Props) {
    const t = useT();
    const { current, available } = useLocale();
    const [purpose, setPurpose] = useState('seek');
    return (
        <>
            <Head title={t('Register')} />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="name">{t('Name')}</Label>
                                <Input
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder={t('Full name')}
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-2"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {t('Password')}
                                </Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder={t('Password')}
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    {t('Confirm password')}
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder={t('Confirm password')}
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="locale">
                                    {t('nav.language')}
                                </Label>
                                <Select
                                    id="locale"
                                    name="locale"
                                    defaultValue={current}
                                >
                                    {available.map((l) => (
                                        <option key={l.code} value={l.code}>
                                            {l.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>

                            <fieldset className="grid gap-2 text-sm">
                                <legend className="mb-2 font-medium">
                                    {t('register.purpose')}
                                </legend>
                                {['seek', 'publish'].map((value) => (
                                    <label
                                        key={value}
                                        className="flex items-center gap-2 rounded-md border p-3"
                                    >
                                        <input
                                            type="radio"
                                            name="purpose"
                                            value={value}
                                            checked={purpose === value}
                                            onChange={() => setPurpose(value)}
                                            className="accent-primary"
                                        />
                                        {t(`register.${value}`)}
                                    </label>
                                ))}
                            </fieldset>

                            {purpose === 'publish' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="publisher_type">
                                        {t('register.publisher_type')}
                                    </Label>
                                    <Select
                                        id="publisher_type"
                                        name="publisher_type"
                                        required
                                        defaultValue=""
                                    >
                                        <option value="" disabled>
                                            —
                                        </option>
                                        {publisherTypes.map((type) => (
                                            <option key={type} value={type}>
                                                {t(`publisher.${type}`)}
                                            </option>
                                        ))}
                                    </Select>
                                    <p className="text-xs text-muted-foreground">
                                        {t('onboarding.legal')}
                                    </p>
                                    <InputError
                                        message={errors.publisher_type}
                                    />
                                </div>
                            )}

                            <Button
                                type="submit"
                                className="mt-2 w-full"
                                tabIndex={5}
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                {t('Create account')}
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            {t('Already have an account?')}{' '}
                            <TextLink href={login()} tabIndex={6}>
                                {t('Log in')}
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Create an account',
    description: 'Enter your details below to create your account',
};
