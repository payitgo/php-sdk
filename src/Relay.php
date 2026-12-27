<?php

declare(strict_types=1);

namespace Payitgo;

/**
 * Keeping your current gateway: your integration goes on calling its routes at
 * payitgo's relay address, with a payitgo key in place of the gateway's, and
 * payitgo creates each payment at your gateway with your gateway's own key,
 * which is set here. The key's mode decides which one is read and set: a test
 * key the test key, a live key the live one. Payitgo turns the relay on for an
 * account (ask support): until then enabled is false and setKey() answers 400.
 */
final class Relay
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * The relay of the key's mode. The key says which gateway key is in use:
     * its last 4 characters and when it was set, plus `next` while a live
     * replacement waits for its day; it is null while the mode has none. The
     * gateway key itself is never returned. Any key of the account may read
     * it, read-only keys included; a storefront's key gets 403.
     *
     * @return array{enabled: bool, livemode: bool, url: string, key: null|array{last4: string, set_at: string, next?: array{last4: string, usable_at: string}}}
     */
    public function get(): array
    {
        return $this->client->request('GET', '/v1/relay')['relay'];
    }

    /**
     * Sets your gateway's API key for the key's mode and returns the relay.
     * Payitgo checks the key with your gateway first: a key the gateway does
     * not accept is refused (400) and nothing changes; a gateway that does not
     * answer is a 502, so try again. A new live key takes over a day later (the
     * one in use stays until then, and `key.next` shows the one waiting); the
     * account's very first live key and every test key are used at once. Setting the key
     * already in use changes nothing, so it is safe to retry. Needs a
     * full-access key of the account: a read-only or storefront key gets 403.
     *
     * @return array{enabled: bool, livemode: bool, url: string, key: null|array{last4: string, set_at: string, next?: array{last4: string, usable_at: string}}}
     * @throws \InvalidArgumentException When $key is empty (nothing is sent).
     */
    public function setKey(string $key): array
    {
        if (trim($key) === '') {
            throw new \InvalidArgumentException('payitgo: the gateway key is required');
        }
        return $this->client->request('PUT', '/v1/relay/key', ['key' => $key])['relay'];
    }
}
